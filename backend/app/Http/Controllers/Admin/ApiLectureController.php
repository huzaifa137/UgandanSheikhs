<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Album;
use App\Models\Track;
use App\Services\LectureOrder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * JSON API behind the admin UI's lecture pages (tracks.html, lecture-editor.html), Step 4c-2b (lectures).
 * The server re-checks role and sheikh scope on EVERY request.
 *   super_admin, editor : everything
 *   sheikh              : only their own lectures, and only inside their own series; cannot delete or restore;
 *                         cannot publish or schedule (an editor reviews first)
 *   moderator           : no access
 * Series membership is changed ONE lecture at a time (place / unplace), never by sending a whole list,
 * so a stale screen cannot wipe lectures someone else added.
 * NOT synced yet: audio file (Step 5), chapters, transcript, featured.
 */
class ApiLectureController extends Controller
{
    /** matches the admin UI default "uploads.requireReview"; becomes a stored setting in 4c-3 */
    private const SHEIKH_NEEDS_REVIEW = true;

    private function me()
    {
        $u = Auth::user();
        abort_unless($u && $u->status === 'Active', 401, 'Unauthenticated.');
        abort_if($u->role === 'moderator', 403, 'You do not have access to lectures.');
        return $u;
    }

    private function staff($u): bool { return in_array($u->role, ['super_admin', 'editor'], true); }

    private function guard($u, ?string $artistId): void
    {
        if ($this->staff($u)) return;
        abort_unless($u->role === 'sheikh' && $artistId !== null && $u->sheikh_id === $artistId, 403, 'You do not have access to this lecture.');
    }

    /** the status as people see it: a scheduled lecture whose time has passed IS published */
    private function status(Track $t): string
    {
        return $t->status === 'Scheduled' && $t->publish_at && $t->publish_at <= gmdate('Y-m-d H:i:s') ? 'Published' : $t->status;
    }

    private function out(Track $t): array
    {
        $status = $this->status($t);
        return ['id' => $t->id, 'title' => $t->title, 'artistId' => $t->artist_id, 'genre' => $t->genre, 'year' => $t->year,
            'duration' => (int) $t->duration, 'description' => $t->description ?? '', 'art' => $t->art,
            'downloadable' => (bool) $t->downloadable, 'explicit' => (bool) $t->explicit, 'status' => $status,
            'bookRef' => $t->book_ref, 'syncPoints' => $t->sync_points,
            'publishAt' => $status === 'Scheduled' && $t->publish_at ? Carbon::parse($t->publish_at, 'UTC')->toIso8601ZuluString() : null,
            'plays' => (int) $t->plays, 'downloads' => (int) $t->downloads, 'likes' => (int) $t->likes, 'deleted' => $t->trashed()];
    }

    private function rules(bool $create = false): array
    {
        return [
            'title' => ($create ? 'required' : 'sometimes|required') . '|string|max:255',
            'artistId' => [$create ? 'required' : 'sometimes', 'string', 'max:96', Rule::exists('artists', 'id')->whereNull('deleted_at')],
            'genre' => 'sometimes|nullable|string|max:255',
            'year' => 'sometimes|nullable|integer|between:1900,2100',
            'duration' => 'sometimes|nullable|integer|between:0,86400',
            'description' => 'sometimes|nullable|string|max:5000',
            'downloadable' => 'sometimes|boolean',
            'explicit' => 'sometimes|boolean',
            'status' => 'sometimes|in:Published,Draft,Scheduled',
            'publishAt' => 'sometimes|nullable|date',
            // the lecture's pages in a book (printed page numbers) and "at this second, show this page"
            'bookRef' => 'sometimes|nullable|array',
            'bookRef.bookId' => ['required_with:bookRef', 'string', Rule::exists('books', 'id')->whereNull('deleted_at')],
            'bookRef.from' => 'required_with:bookRef|integer',
            'bookRef.to' => 'required_with:bookRef|integer|gte:bookRef.from',
            'syncPoints' => 'sometimes|nullable|array|max:500',
            'syncPoints.*.t' => 'required|integer|min:0',
            'syncPoints.*.page' => 'required|integer',
            'art' => ['sometimes', 'nullable', 'string', 'max:255', 'regex:/^(?!data:|javascript:)/i'],
        ];
    }

    public function index(): JsonResponse
    {
        $u = $this->me();
        $q = Track::withTrashed()->orderBy('sort')->orderBy('title');
        if ($u->role === 'sheikh') $q->where('artist_id', $u->sheikh_id);
        return response()->json(['lectures' => $q->get()->map(fn ($t) => $this->out($t))->values()]);
    }

    public function store(Request $r): JsonResponse
    {
        $u = $this->me();
        $d = $r->validate(['id' => ['required', 'string', 'max:96', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/']] + $this->rules(true));
        $this->guard($u, $d['artistId']);
        $old = Track::withTrashed()->find($d['id']);
        if ($old) {
            // The page can be left before the answer arrives, and the UI then sends the same create again: accept the replay.
            if ($old->trashed() || $old->artist_id !== $d['artistId'] || $old->title !== $d['title']) {
                return response()->json(['message' => 'A lecture with this id already exists. Reload the page and try again.'], 409);
            }
            $old->update($this->clean($u, $d, $old));
            return response()->json($this->out($old->refresh()));
        }
        $t = Track::create($this->clean($u, $d, null) + ['id' => $d['id'], 'sort' => (int) Track::withTrashed()->max('sort') + 1]);
        return response()->json($this->out($t->refresh()), 201);
    }

    public function update(Request $r, string $id): JsonResponse
    {
        $u = $this->me();
        $t = Track::withTrashed()->findOrFail($id);
        $this->guard($u, $t->artist_id);
        abort_if($t->trashed(), 409, 'This lecture is in the trash. Restore it first.');
        $d = $r->validate($this->rules());
        if (isset($d['artistId'])) $this->guard($u, $d['artistId']);
        $t->update($this->clean($u, $d, $t));
        return response()->json($this->out($t->refresh()));
    }

    public function destroy(string $id): JsonResponse
    {
        $u = $this->me();
        abort_unless($this->staff($u), 403, 'Only editors and super admins can delete lectures.');
        Track::findOrFail($id)->delete();       // soft delete: its places in series are kept for a restore
        return response()->json(['ok' => true]);
    }

    public function restore(string $id): JsonResponse
    {
        $u = $this->me();
        abort_unless($this->staff($u), 403, 'Only editors and super admins can restore lectures.');
        $t = Track::onlyTrashed()->findOrFail($id);
        $t->restore();
        return response()->json($this->out($t->refresh()));
    }

    /** PUT series/{id}/lectures/{track} {position}: add the lecture to the series, or move it inside it */
    public function place(Request $r, string $id, string $track): JsonResponse
    {
        $u = $this->me();
        [$a, $t] = $this->pair($u, $id, $track);
        abort_if($a->trashed(), 409, 'This series is in the trash. Restore it first.');
        abort_if($t->trashed(), 409, 'This lecture is in the trash. Restore it first.');
        $d = $r->validate(['position' => 'required|integer|min:0|max:100000']);

        DB::transaction(function () use ($u, $a, $t, $d) {
            $current = DB::table('album_track')->where('album_id', $a->id)->orderBy('sort')->orderBy('track_id')->lockForUpdate()->pluck('track_id')->all();
            $hidden = DB::table('tracks')->whereIn('id', $current)->where(function ($q) use ($u) {
                $q->whereNotNull('deleted_at');
                if ($u->role === 'sheikh') $q->orWhere('artist_id', '!=', $u->sheikh_id);
            })->pluck('id')->all();
            foreach (LectureOrder::place($current, $hidden, $t->id, (int) $d['position']) as $n => $tid) {
                DB::table('album_track')->updateOrInsert(['album_id' => $a->id, 'track_id' => $tid], ['sort' => $n]);
            }
        });
        return response()->json(['ok' => true]);
    }

    /** DELETE series/{id}/lectures/{track}: take the lecture out of this series only (fine if it was not in it) */
    public function unplace(string $id, string $track): JsonResponse
    {
        $u = $this->me();
        [$a, $t] = $this->pair($u, $id, $track);
        DB::table('album_track')->where('album_id', $a->id)->where('track_id', $t->id)->delete();
        return response()->json(['ok' => true]);
    }

    private function pair($u, string $albumId, string $trackId): array
    {
        $a = Album::withTrashed()->findOrFail($albumId);
        $t = Track::withTrashed()->findOrFail($trackId);
        $this->guard($u, $a->artist_id);
        $this->guard($u, $t->artist_id);
        return [$a, $t];
    }

    /** UI field names -> columns, defaults for blanks, publishing rules. $old = null when creating. */
    private function clean($u, array $d, ?Track $old): array
    {
        $out = [];
        foreach (['title', 'genre', 'year', 'duration', 'description', 'downloadable', 'explicit', 'art', 'status'] as $k) {
            if (array_key_exists($k, $d)) $out[$k] = $d[$k];
        }
        if (array_key_exists('artistId', $d)) $out['artist_id'] = $d['artistId'];
        if (array_key_exists('bookRef', $d)) {
            $ref = $d['bookRef'] ?: null;
            if ($ref && !$this->staff($u)) {
                abort_unless(DB::table('books')->where('id', $ref['bookId'])->where('sheikh_id', $u->sheikh_id)->exists(), 403, 'You can only link your own books.');
            }
            $out['book_ref'] = $ref ? ['bookId' => $ref['bookId'], 'from' => (int) $ref['from'], 'to' => (int) $ref['to']] : null;
            if (!$ref) $out['sync_points'] = null;
        }
        if (array_key_exists('syncPoints', $d) && (!array_key_exists('bookRef', $d) || $d['bookRef'])) $out['sync_points'] = $d['syncPoints'] ?: null;
        if (array_key_exists('duration', $out) && $out['duration'] === null) $out['duration'] = 0;
        if (!$old && !isset($out['status'])) $out['status'] = 'Draft';

        $status = $out['status'] ?? null;
        $was = $old ? $this->status($old) : null;
        if (self::SHEIKH_NEEDS_REVIEW && !$this->staff($u) && $status !== null && $status !== 'Draft') {
            abort_unless($status === $was, 403, 'A review is required: save it as a draft and an editor will publish it.');
        }
        $at = !empty($d['publishAt']) ? Carbon::parse($d['publishAt'])->utc()->format('Y-m-d H:i:s') : null;
        if ($status === 'Scheduled') {
            $at = $at ?? ($old->publish_at ?? null);
            abort_if($at === null, 422, 'A scheduled lecture needs a publish date.');
            // a sheikh account may not move the time of a schedule an editor approved
            abort_if(self::SHEIKH_NEEDS_REVIEW && !$this->staff($u) && $old && $at !== $old->publish_at, 403, 'Only an editor can change the publish time.');
            $out['publish_at'] = $at;
        } elseif ($status !== null) {
            $out['publish_at'] = null;
        }
        return $out;
    }
}
