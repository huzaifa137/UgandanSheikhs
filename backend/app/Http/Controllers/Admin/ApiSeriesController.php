<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Album;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * JSON API behind the admin UI's series page (artistcamp/admin/albums.html), Step 4c-2b (series).
 * The server re-checks role and sheikh scope on EVERY request: hiding a button in the UI is not security.
 *   super_admin, editor : everything
 *   sheikh              : only series of their own sheikh; can add, edit and publish them, cannot delete or restore
 *   moderator           : no access
 * Which lectures sit in a series (and their order) is read here (`trackIds`) and changed through ApiLectureController.
 * Which books belong to it is read here (`bookIds`) and changed through ApiBookController.
 */
class ApiSeriesController extends Controller
{
    private const TYPES = ['Series', 'Short Series', 'Single Lecture', 'Compilation'];

    private function me()
    {
        $u = Auth::user();
        abort_unless($u && $u->status === 'Active', 401, 'Unauthenticated.');
        return $u;
    }

    private function staff($u): bool { return in_array($u->role, ['super_admin', 'editor'], true); }

    /** may this account touch a series of this sheikh? */
    private function guard($u, ?string $artistId): void
    {
        if ($this->staff($u)) return;
        abort_unless($u->role === 'sheikh' && $artistId !== null && $u->sheikh_id === $artistId, 403, 'You do not have access to this series.');
    }

    private function out(Album $a): array
    {
        return ['id' => $a->id, 'title' => $a->title, 'artistId' => $a->artist_id, 'type' => $a->type, 'genre' => $a->genre, 'year' => $a->year,
            'art' => $a->art, 'description' => $a->description, 'label' => $a->label, 'copyright' => $a->copyright, 'status' => $a->status,
            'deleted' => $a->trashed(),
            'trackIds' => DB::table('album_track')->where('album_id', $a->id)->orderBy('sort')->orderBy('track_id')->pluck('track_id')->all(),
            'bookIds' => DB::table('book_series')->where('album_id', $a->id)->orderBy('sort')->orderBy('book_id')->pluck('book_id')->all()];
    }

    private function rules(bool $create = false): array
    {
        $pre = $create ? 'required' : 'sometimes|required';
        return [
            'title' => $pre . '|string|max:255',
            'artistId' => [$create ? 'required' : 'sometimes', 'string', 'max:96', Rule::exists('artists', 'id')->whereNull('deleted_at')],
            'type' => ['sometimes', 'nullable', Rule::in(self::TYPES)],
            'genre' => 'sometimes|nullable|string|max:255',
            'year' => 'sometimes|nullable|integer|between:1900,2100',
            'description' => 'sometimes|nullable|string|max:5000',
            'label' => 'sometimes|nullable|string|max:255',
            'copyright' => 'sometimes|nullable|string|max:255',
            'status' => 'sometimes|in:Published,Draft',
            // artwork is a file (Step 5): only a relative path or an https URL is stored, never an inline data: image
            'art' => ['sometimes', 'nullable', 'string', 'max:255', 'regex:/^(?!data:|javascript:)/i'],
        ];
    }

    public function index(): JsonResponse
    {
        $u = $this->me();
        abort_if($u->role === 'moderator', 403, 'You do not have access to series.');
        $q = Album::withTrashed()->orderBy('sort')->orderBy('title');
        if ($u->role === 'sheikh') $q->where('artist_id', $u->sheikh_id);
        return response()->json(['series' => $q->get()->map(fn ($a) => $this->out($a))->values()]);
    }

    public function store(Request $r): JsonResponse
    {
        $u = $this->me();
        abort_if($u->role === 'moderator', 403, 'You do not have access to series.');
        $d = $r->validate(['id' => ['required', 'string', 'max:96', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/']] + $this->rules(true));
        $this->guard($u, $d['artistId']);
        if (Album::withTrashed()->whereKey($d['id'])->exists()) {     // ids are permanent, even after delete
            return response()->json(['message' => 'A series with this id already exists. Reload the page and try again.'], 409);
        }
        $a = Album::create($this->clean($d) + ['id' => $d['id'], 'sort' => (int) Album::withTrashed()->max('sort') + 1]);
        return response()->json($this->out($a->refresh()), 201);
    }

    public function update(Request $r, string $id): JsonResponse
    {
        $u = $this->me();
        $a = Album::withTrashed()->findOrFail($id);
        $this->guard($u, $a->artist_id);
        abort_if($a->trashed(), 409, 'This series is in the trash. Restore it first.');
        $d = $r->validate($this->rules());
        if (isset($d['artistId'])) $this->guard($u, $d['artistId']);      // a sheikh account cannot hand a series to someone else
        $a->update($this->clean($d));
        return response()->json($this->out($a->refresh()));
    }

    public function destroy(string $id): JsonResponse
    {
        $u = $this->me();
        abort_unless($this->staff($u), 403, 'Only editors and super admins can delete series.');
        Album::findOrFail($id)->delete();       // soft delete: the id stays reserved; the series leaves the catalog
        return response()->json(['ok' => true]);
    }

    public function restore(string $id): JsonResponse
    {
        $u = $this->me();
        abort_unless($this->staff($u), 403, 'Only editors and super admins can restore series.');
        $a = Album::onlyTrashed()->findOrFail($id);
        $a->restore();
        return response()->json($this->out($a->refresh()));
    }

    /** UI field names -> column names, and sensible defaults for blanks */
    private function clean(array $d): array
    {
        $out = [];
        foreach (['title', 'genre', 'year', 'description', 'label', 'copyright', 'status', 'art', 'type'] as $k) {
            if (array_key_exists($k, $d)) $out[$k] = $d[$k];
        }
        if (array_key_exists('artistId', $d)) $out['artist_id'] = $d['artistId'];
        if (array_key_exists('type', $out) && $out['type'] === null) $out['type'] = 'Series';
        if (array_key_exists('label', $out) && $out['label'] === null) $out['label'] = 'Ugandan Sheikhs';
        return $out;
    }
}
