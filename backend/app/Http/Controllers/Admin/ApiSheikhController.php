<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Artist;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;

/**
 * JSON API behind the admin UI's sheikhs page (artistcamp/admin/artists.html), Step 4c-2b.
 * The server re-checks role and sheikh scope on EVERY request: hiding a button in the UI is not security.
 *   super_admin, editor : everything
 *   sheikh              : only their own row; can edit and publish it, cannot create, delete, verify
 *   moderator           : no access
 */
class ApiSheikhController extends Controller
{
    /** Only these columns are ever written from the UI. (`featured` lives in the browser until a later slice.) */
    private const FIELDS = ['name', 'bio', 'city', 'country', 'status', 'verified', 'followers', 'listeners', 'genre', 'img', 'cover'];

    private function me()
    {
        $u = Auth::user();
        abort_unless($u && $u->status === 'Active', 401, 'Unauthenticated.');
        return $u;
    }

    private function staff($u): bool { return in_array($u->role, ['super_admin', 'editor'], true); }

    /** may this account touch this sheikh at all? */
    private function guard($u, ?string $id = null): void
    {
        if ($this->staff($u)) return;
        abort_unless($u->role === 'sheikh' && $id !== null && $u->sheikh_id === $id, 403, 'You do not have access to this sheikh.');
    }

    private function out(Artist $a): array
    {
        return ['id' => $a->id, 'name' => $a->name, 'bio' => $a->bio, 'city' => $a->city, 'country' => $a->country, 'status' => $a->status,
            'verified' => (bool) $a->verified, 'followers' => $a->followers, 'listeners' => $a->listeners, 'genre' => $a->genre,
            'img' => $a->img, 'cover' => $a->cover, 'deleted' => $a->trashed()];
    }

    private function rules(bool $create = false): array
    {
        return [
            'name' => ($create ? 'required' : 'sometimes|required') . '|string|max:255',
            'bio' => 'sometimes|nullable|string|max:5000',
            'city' => 'sometimes|nullable|string|max:255',
            'country' => 'sometimes|nullable|string|max:255',
            'status' => 'sometimes|in:Published,Draft',
            'verified' => 'sometimes|boolean',
            'followers' => 'sometimes|nullable|string|max:16',
            'listeners' => 'sometimes|nullable|string|max:16',
            'genre' => 'sometimes|nullable|string|max:255',
            // photos are files (Step 5): only a relative path or an https URL is stored, never an inline data: image
            'img' => ['sometimes', 'nullable', 'string', 'max:255', 'regex:/^(?!data:|javascript:)/i'],
            'cover' => ['sometimes', 'nullable', 'string', 'max:255', 'regex:/^(?!data:|javascript:)/i'],
        ];
    }

    public function index(): JsonResponse
    {
        $u = $this->me();
        abort_if($u->role === 'moderator', 403, 'You do not have access to sheikhs.');
        $q = Artist::withTrashed()->orderBy('sort')->orderBy('name');
        if ($u->role === 'sheikh') $q->whereKey($u->sheikh_id);
        return response()->json(['sheikhs' => $q->get()->map(fn ($a) => $this->out($a))->values()]);
    }

    public function store(Request $r): JsonResponse
    {
        $u = $this->me();
        abort_unless($this->staff($u), 403, 'Only editors and super admins can add sheikhs.');
        $d = $r->validate(['id' => ['required', 'string', 'max:96', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/']] + $this->rules(true));
        if (Artist::withTrashed()->whereKey($d['id'])->exists()) {     // ids are permanent, even after delete
            return response()->json(['message' => 'A sheikh with this name already exists.'], 409);
        }
        $a = Artist::create($this->clean($d) + ['id' => $d['id'], 'sort' => (int) Artist::withTrashed()->max('sort') + 1]);
        return response()->json($this->out($a->refresh()), 201);
    }

    public function update(Request $r, string $id): JsonResponse
    {
        $u = $this->me();
        $this->guard($u, $id);
        $a = Artist::withTrashed()->findOrFail($id);
        abort_if($a->trashed(), 409, 'This sheikh is in the trash. Restore it first.');
        $d = $this->clean($r->validate($this->rules()));
        if ($u->role === 'sheikh') unset($d['verified'], $d['followers'], $d['listeners']);   // staff-only fields
        $a->update($d);
        return response()->json($this->out($a->refresh()));
    }

    public function destroy(string $id): JsonResponse
    {
        $u = $this->me();
        abort_unless($this->staff($u), 403, 'Only editors and super admins can delete sheikhs.');
        Artist::findOrFail($id)->delete();      // soft delete: the id stays reserved; their series and lectures leave the catalog too
        return response()->json(['ok' => true]);
    }

    public function restore(string $id): JsonResponse
    {
        $u = $this->me();
        abort_unless($this->staff($u), 403, 'Only editors and super admins can restore sheikhs.');
        $a = Artist::onlyTrashed()->findOrFail($id);
        $a->restore();
        return response()->json($this->out($a->refresh()));
    }

    /** "Publish catalog" button: same as `php artisan catalog:export` */
    public function export(): JsonResponse
    {
        $u = $this->me();
        abort_unless($this->staff($u), 403, 'Only editors and super admins can publish the catalog.');
        $code = Artisan::call('catalog:export');
        $out = trim(Artisan::output());
        return response()->json(['ok' => $code === 0, 'message' => $out ?: 'Export finished.'], $code === 0 ? 200 : 422);
    }

    private function clean(array $d): array
    {
        $out = array_intersect_key($d, array_flip(self::FIELDS));
        foreach (['followers', 'listeners'] as $k) if (array_key_exists($k, $out) && $out[$k] === null) $out[$k] = '0';
        if (array_key_exists('genre', $out) && $out['genre'] === null) $out['genre'] = 'Islamic Studies';
        if (array_key_exists('country', $out) && $out['country'] === null) $out['country'] = 'Uganda';
        return $out;
    }
}
