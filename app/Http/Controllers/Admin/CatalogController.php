<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Series;
use App\Models\Sheikh;
use App\Models\Staff;
use App\Models\Topic;
use App\Support\ImageUpload;
use App\Support\Permissions;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Create, edit, trash and restore topics, sheikhs and series.
 * {kind} uses the admin pages' names: genre = topic, artist = sheikh, album = series.
 */
class CatalogController extends Controller
{
    private const MODELS = ['genre' => Topic::class, 'artist' => Sheikh::class, 'album' => Series::class];

    private const NAMES = ['genre' => 'topic', 'artist' => 'sheikh', 'album' => 'series'];

    public function store(Request $request, string $kind): JsonResponse
    {
        $staff = $this->staff($request);
        $this->allow($staff, $kind, 'content.edit');
        abort_if($staff->role === 'sheikh' && $kind !== 'album', 403);

        $code = $request->validate([
            'id' => ['required', 'string', 'max:100', 'regex:/^[a-z0-9-]+$/', Rule::unique((new (self::MODELS[$kind]))->getTable(), 'code')],
        ], ['id.unique' => 'One with this name already exists (look in the trash too).'])['id'];

        $record = new (self::MODELS[$kind]);
        $record->code = $code;
        $this->fill($request, $staff, $kind, $record);
        $this->log($staff, 'Created', $kind, $record);

        return response()->json(['ok' => true], 201);
    }

    public function update(Request $request, string $kind, string $code): JsonResponse
    {
        $staff = $this->staff($request);
        $this->allow($staff, $kind, 'content.edit');
        $record = $this->find($staff, $kind, $code);

        $this->fill($request, $staff, $kind, $record);
        if ($record->wasChanged()) {
            $this->log($staff, 'Edited', $kind, $record, implode(', ', array_diff(array_keys($record->getChanges()), ['updated_at'])));
        }

        return response()->json(['ok' => true]);
    }

    public function destroy(Request $request, string $kind, string $code): JsonResponse
    {
        $staff = $this->staff($request);
        $this->allow($staff, $kind, 'content.delete');
        $record = $this->find($staff, $kind, $code);

        if (! $record->trashed()) {
            $record->deleted_by = $staff->name;
            $record->save();
            $record->delete();
            $this->log($staff, 'Deleted', $kind, $record, 'Moved to trash');
        }

        return response()->json(['ok' => true]);
    }

    public function restore(Request $request, string $kind, string $code): JsonResponse
    {
        $staff = $this->staff($request);
        $this->allow($staff, $kind, 'trash.restore');
        $record = $this->find($staff, $kind, $code);

        $record->deleted_by = null;
        $record->restore();
        $this->log($staff, 'Restored', $kind, $record, 'Back from trash');

        return response()->json(['ok' => true]);
    }

    public function purge(Request $request, string $kind, string $code): JsonResponse
    {
        $staff = $this->staff($request);
        abort_unless($staff->role === Permissions::SUPER, 403);
        $record = $this->find($staff, $kind, $code);
        abort_unless($record->trashed(), 409, 'Move it to the trash first.');

        if ($kind === 'artist' && Series::withTrashed()->where('sheikh_id', $record->id)->exists()) {
            throw ValidationException::withMessages(['id' => 'This sheikh still has series. Delete those forever first.']);
        }

        if ($kind === 'artist' && \App\Models\Lecture::withTrashed()->where('sheikh_id', $record->id)->exists()) {
            throw ValidationException::withMessages(['id' => 'This sheikh still has lectures. Delete those forever first.']);
        }

        if ($kind === 'artist' && \App\Models\Book::withTrashed()->where('sheikh_id', $record->id)->exists()) {
            throw ValidationException::withMessages(['id' => 'This sheikh still has books. Delete those forever first.']);
        }

        $image = $record->image;
        $this->log($staff, 'Deleted forever', $kind, $record);
        $record->forceDelete();
        ImageUpload::delete($image);

        return response()->json(['ok' => true]);
    }

    private function fill(Request $request, Staff $staff, string $kind, Model $record): void
    {
        $new = ! $record->exists;
        $need = fn (array $rules) => array_merge([$new ? 'required' : 'sometimes', 'required'], $rules);
        $status = ['sometimes', Rule::in(['Published', 'Draft'])];

        if ($kind === 'genre') {
            $data = $request->validate([
                'name' => $need(['string', 'min:2', 'max:100', Rule::unique('topics', 'name')->ignore($record)]),
                'slug' => $need(['string', 'max:100', 'regex:/^[a-z0-9-]+$/', Rule::unique('topics', 'slug')->ignore($record)]),
                'color' => ['sometimes', 'regex:/^#[0-9a-fA-F]{6}$/'],
            ]);
            $record->fill($data)->save();

            return;
        }

        if ($kind === 'artist') {
            $data = $request->validate([
                'name' => $need(['string', 'min:3', 'max:120']),
                'city' => ['sometimes', 'nullable', 'string', 'max:80'],
                'country' => ['sometimes', 'nullable', 'string', 'max:80'],
                'bio' => ['sometimes', 'nullable', 'string', 'max:600'],
                'status' => $status,
                'featured' => ['sometimes', 'boolean'],
                'verified' => ['sometimes', 'boolean'],
                'img' => ['sometimes', 'nullable', 'string'],
            ]);
            foreach (['city', 'country'] as $text) {
                if (array_key_exists($text, $data)) {
                    $data[$text] ??= '';
                }
            }
            $this->save($staff, $record, $data, 'img', 'sheikhs');

            return;
        }

        $data = $request->validate([
            'title' => $need(['string', 'min:3', 'max:191']),
            'artistId' => $need(['string', Rule::exists('sheikhs', 'code')->whereNull('deleted_at')]),
            'genre' => ['sometimes', 'nullable', 'string', 'max:100'],
            'type' => ['sometimes', Rule::in(['Series', 'Short Series', 'Single Lecture', 'Compilation'])],
            'year' => ['sometimes', 'integer', 'between:1990,2100'],
            'description' => ['sometimes', 'nullable', 'string', 'max:600'],
            'label' => ['sometimes', 'nullable', 'string', 'max:120'],
            'copyright' => ['sometimes', 'nullable', 'string', 'max:191'],
            'status' => $status,
            'featured' => ['sometimes', 'boolean'],
            'bookIds' => ['sometimes', 'array', 'max:20'],
            'bookIds.*' => ['string', 'max:40'],
            'art' => ['sometimes', 'nullable', 'string'],
        ]);

        if (isset($data['artistId'])) {
            abort_if($staff->role === 'sheikh' && $data['artistId'] !== $staff->sheikh_ref, 403);
            $record->sheikh_id = Sheikh::where('code', $data['artistId'])->value('id');
        }
        if (array_key_exists('genre', $data) && $data['genre'] !== $record->topic?->name) {
            $record->topic_id = $data['genre']
                ? (Topic::where('name', $data['genre'])->value('id') ?? throw ValidationException::withMessages(['genre' => 'That topic does not exist.']))
                : null;
        }
        if (array_key_exists('label', $data)) {
            $record->publisher = (string) $data['label'];
        }
        if (array_key_exists('copyright', $data)) {
            $data['copyright'] ??= '';
        }
        if (array_key_exists('bookIds', $data)) {
            $record->book_ids = $data['bookIds'];
        }
        $record->year ??= now()->year;
        unset($data['artistId'], $data['genre'], $data['label'], $data['bookIds']);

        $this->save($staff, $record, $data, 'art', 'series');
    }

    private function save(Staff $staff, Model $record, array $data, string $imageField, string $folder): void
    {
        $picture = $data[$imageField] ?? null;
        unset($data[$imageField]);

        // A sheikh account edits its own words and pictures, not where it is promoted.
        if ($staff->role === 'sheikh') {
            unset($data['featured'], $data['verified']);
        }

        $old = $record->image;
        $record->fill($data);
        // Anything that is not a new data URL is the picture the page already had.
        if ($picture && str_starts_with($picture, 'data:')) {
            $record->image = ImageUpload::store($picture, $folder, $imageField);
        }
        $record->save();

        if ($old !== $record->image) {
            ImageUpload::delete($old);
        }
    }

    private function find(Staff $staff, string $kind, string $code): Model
    {
        $record = self::MODELS[$kind]::withTrashed()->where('code', $code)->firstOrFail();

        if ($staff->role === 'sheikh') {
            $owner = match ($kind) {
                'artist' => $record->code,
                'album' => $record->sheikh->code,
                default => null,
            };
            abort_unless($owner !== null && $owner === $staff->sheikh_ref, 403);
        }

        return $record;
    }

    private function allow(Staff $staff, string $kind, string $ability): void
    {
        abort_unless(Permissions::can($staff->role, $ability), 403);
        abort_if($kind === 'genre' && ! Permissions::canPage($staff->role, 'genres'), 403);
    }

    private function staff(Request $request): Staff
    {
        return $request->attributes->get('staff');
    }

    private function log(Staff $staff, string $action, string $kind, Model $record, string $detail = ''): void
    {
        AuditLog::record($staff, $action, self::NAMES[$kind], $record->title ?? $record->name, $detail, $record->code);
    }
}
