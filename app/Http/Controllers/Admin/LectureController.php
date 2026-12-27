<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{AuditLog, Lecture, Series, Sheikh, Topic};
use App\Support\Permissions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class LectureController extends Controller
{
    /** POST creates (with an optional audio file) or, with a code, edits. PUT sends single fields. */
    public function save(Request $request, ?string $code = null)
    {
        $staff = $this->allow($request, 'content.edit');
        $lecture = $code ? $this->find($request, $code) : new Lecture(['code' => 'lec-'.Str::lower(Str::random(10)), 'year' => now()->year]);
        $need = $code ? 'sometimes' : 'required';

        $data = $request->validate([
            'title' => [$need, 'string', 'min:3', 'max:191'],
            'artistId' => [$need, Rule::exists('sheikhs', 'code')->whereNull('deleted_at')],
            'genre' => ['sometimes', 'nullable', Rule::exists('topics', 'name')],
            'seriesId' => ['sometimes', 'nullable', 'string'],
            'description' => ['sometimes', 'nullable', 'string', 'max:1200'],
            'year' => ['sometimes', 'integer', 'between:1990,2100'],
            'duration' => ['sometimes', 'integer', 'between:0,86400'],
            'status' => ['sometimes', Rule::in(['Draft', 'Scheduled', 'Published'])],
            'publishAt' => ['required_if:status,Scheduled', 'nullable', 'date'],
            'downloadable' => ['sometimes', 'boolean'],
            'featured' => ['sometimes', 'boolean'],
            // The extension and the detected content must both be audio.
            'audio' => ['sometimes', 'file', 'extensions:mp3,m4a,wav,ogg,flac', 'mimes:mp3,m4a,mp4,wav,ogg,flac', 'max:204800'],
        ]);

        if (isset($data['artistId'])) {
            abort_if($staff->role === 'sheikh' && $data['artistId'] !== $staff->sheikh_ref, 403);
            $lecture->sheikh_id = Sheikh::where('code', $data['artistId'])->value('id');
        }
        if (array_key_exists('genre', $data)) {
            $lecture->topic_id = Topic::where('name', $data['genre'])->value('id');
        }
        if (array_key_exists('seriesId', $data)) {
            // Only a series of the same sheikh; anything else means "no series".
            $id = Series::where('code', $data['seriesId'])->where('sheikh_id', $lecture->sheikh_id)->value('id');
            if ($id !== $lecture->series_id) {
                $lecture->series_id = $id;
                $lecture->position = $id ? Lecture::where('series_id', $id)->max('position') + 1 : 0;
            }
        }
        if (array_key_exists('publishAt', $data)) {
            $lecture->publish_at = $data['publishAt'] ? \Carbon\Carbon::parse($data['publishAt'])->setTimezone(config('app.timezone')) : null;
        }
        $lecture->fill(collect($data)->only(['title', 'description', 'year', 'duration', 'status', 'downloadable'])->all());
        if (isset($data['featured']) && $staff->role !== 'sheikh') {
            $lecture->featured = $data['featured'];
        }

        $old = $lecture->audio_path;
        if ($file = $request->file('audio')) {
            $lecture->audio_path = $file->store('lectures', 'local');
        }
        abort_if(in_array($lecture->status, ['Published', 'Scheduled']) && ! $lecture->audio_path, 422, 'Attach the audio before publishing.');
        $lecture->save();
        if ($old && $old !== $lecture->audio_path) {
            Storage::disk('local')->delete($old);
        }
        AuditLog::record($staff, $code ? 'Edited' : 'Created', 'lecture', $lecture->title, '', $lecture->code);

        return response()->json(['ok' => true, 'id' => $lecture->code], $code ? 200 : 201);
    }

    public function destroy(Request $request, string $code)
    {
        $staff = $this->allow($request, 'content.delete');
        $lecture = $this->find($request, $code);
        if (! $lecture->trashed()) {
            $lecture->update(['deleted_by' => $staff->name]);
            $lecture->delete();
            AuditLog::record($staff, 'Deleted', 'lecture', $lecture->title, 'Moved to trash', $code);
        }

        return response()->json(['ok' => true]);
    }

    public function restore(Request $request, string $code)
    {
        $staff = $this->allow($request, 'trash.restore');
        $lecture = $this->find($request, $code);
        $lecture->deleted_by = null;
        $lecture->restore();
        AuditLog::record($staff, 'Restored', 'lecture', $lecture->title, '', $code);

        return response()->json(['ok' => true]);
    }

    public function purge(Request $request, string $code)
    {
        $staff = $request->attributes->get('staff');
        abort_unless($staff->role === Permissions::SUPER, 403);
        $lecture = $this->find($request, $code);
        abort_unless($lecture->trashed(), 409);
        AuditLog::record($staff, 'Deleted forever', 'lecture', $lecture->title, '', $code);
        $path = $lecture->audio_path;
        $lecture->forceDelete();
        if ($path) {
            Storage::disk('local')->delete($path);
        }

        return response()->json(['ok' => true]);
    }

    private function allow(Request $request, string $ability)
    {
        $staff = $request->attributes->get('staff');
        abort_unless(Permissions::can($staff->role, $ability), 403);

        return $staff;
    }

    private function find(Request $request, string $code): Lecture
    {
        $lecture = Lecture::withTrashed()->where('code', $code)->firstOrFail();
        $staff = $request->attributes->get('staff');
        abort_if($staff->role === 'sheikh' && $lecture->sheikh->code !== $staff->sheikh_ref, 403);

        return $lecture;
    }
}
