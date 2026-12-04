<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Genre;
use App\Services\TopicRename;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * JSON API behind the admin UI's topics page (artistcamp/admin/genres.html), Step 4c-2b (topics).
 * The server re-checks the role on EVERY request: hiding a button in the UI is not security.
 *   super_admin, editor : read and change topics
 *   sheikh, moderator   : read only (topic names are public in the catalog anyway)
 *
 * The topic's id IS its web address (slug) and never changes. Items keep the topic as TEXT, so a rename rewrites that text on
 * sheikhs, series, lectures and books (trashed rows too) in ONE transaction here: the browser sends one request, not hundreds.
 */
class ApiTopicController extends Controller
{
    private function me()
    {
        $u = Auth::user();
        abort_unless($u && $u->status === 'Active', 401, 'Unauthenticated.');
        return $u;
    }

    private function staff($u): bool { return in_array($u->role, ['super_admin', 'editor'], true); }

    private function out(Genre $g): array
    {
        return ['id' => $g->id, 'slug' => $g->id, 'name' => $g->name, 'color' => $g->color, 'deleted' => $g->trashed()];
    }

    private function rules(bool $create = false): array
    {
        return [
            'name' => ($create ? 'required' : 'sometimes|required') . '|string|min:2|max:40',
            'color' => ['sometimes', 'nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ];
    }

    /** is another LIVE topic already called this (any letter case)? */
    private function nameTaken(string $name, ?string $exceptId = null): bool
    {
        $q = Genre::query()->whereRaw('LOWER(name) = ?', [mb_strtolower($name)]);       // soft-deleted topics are skipped by the model
        if ($exceptId !== null) $q->where('id', '!=', $exceptId);
        return $q->exists();
    }

    public function index(): JsonResponse
    {
        $this->me();
        return response()->json(['topics' => Genre::withTrashed()->orderBy('sort')->orderBy('name')->get()->map(fn ($g) => $this->out($g))->values()]);
    }

    public function store(Request $r): JsonResponse
    {
        $u = $this->me();
        abort_unless($this->staff($u), 403, 'Only editors and super admins can add topics.');
        $d = $r->validate(['id' => ['required', 'string', 'max:64', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/']] + $this->rules(true));
        if (Genre::withTrashed()->whereKey($d['id'])->exists()) {     // addresses are permanent, even after delete
            return response()->json(['message' => 'A topic with this address already exists (it may be in the trash).'], 409);
        }
        if ($this->nameTaken($d['name'])) {
            return response()->json(['message' => 'A topic with this name already exists.'], 409);
        }
        $g = Genre::create(['id' => $d['id'], 'name' => $d['name'], 'color' => $d['color'] ?? '#0E7F5C', 'sort' => (int) Genre::withTrashed()->max('sort') + 1]);
        return response()->json($this->out($g->refresh()), 201);
    }

    public function update(Request $r, string $id): JsonResponse
    {
        $u = $this->me();
        abort_unless($this->staff($u), 403, 'Only editors and super admins can change topics.');
        $d = $r->validate($this->rules() + ['slug' => 'sometimes|nullable|string']);
        if (isset($d['slug']) && $d['slug'] !== $id) {
            return response()->json(['message' => 'The address of a topic cannot change: phones and links already use it.'], 422);
        }

        $moved = [];
        $g = DB::transaction(function () use ($id, $d, &$moved) {
            $g = Genre::withTrashed()->lockForUpdate()->findOrFail($id);
            abort_if($g->trashed(), 409, 'This topic is in the trash. Restore it first.');
            $old = $g->name;
            if (isset($d['name']) && $d['name'] !== $old) {
                abort_if($this->nameTaken($d['name'], $id), 409, 'Another topic already has this name.');
                // the old name comes from THIS row, not from the browser: a stale screen cannot rewrite the wrong text
                $moved = TopicRename::cascade(fn (string $table, string $column) => DB::table($table)->where($column, $old)->update([$column => $d['name']]));
            }
            $set = array_intersect_key($d, ['name' => 1, 'color' => 1]);
            if (array_key_exists('color', $set) && $set['color'] === null) $set['color'] = '#0E7F5C';
            $g->update($set);
            return $g;
        });

        return response()->json($this->out($g->refresh()) + ['moved' => $moved]);
    }

    public function destroy(string $id): JsonResponse
    {
        $u = $this->me();
        abort_unless($this->staff($u), 403, 'Only editors and super admins can delete topics.');
        $g = Genre::withTrashed()->findOrFail($id);
        if (!$g->trashed()) $g->delete();       // soft delete: items keep the topic name; it is just no longer a tile or filter
        return response()->json(['ok' => true]);
    }

    public function restore(string $id): JsonResponse
    {
        $u = $this->me();
        abort_unless($this->staff($u), 403, 'Only editors and super admins can restore topics.');
        $g = Genre::onlyTrashed()->findOrFail($id);
        if ($this->nameTaken($g->name, $id)) {
            return response()->json(['message' => 'Another topic now has this name. Rename that one first.'], 409);
        }
        $g->restore();
        return response()->json($this->out($g->refresh()));
    }
}
