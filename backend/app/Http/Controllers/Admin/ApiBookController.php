<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Album;
use App\Models\Book;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * JSON API behind the admin UI's books page (books.html), Step 4c-2b (books).
 *   super_admin, editor : everything
 *   sheikh              : only their own books and series; cannot publish (review first), feature, delete or restore
 *   moderator           : no access
 * Which series a book belongs to is changed one link at a time (link / unlink).
 * The PDF and uploaded covers are NOT sent yet (Step 5): a book without a `file` is kept out of the catalog.
 */
class ApiBookController extends Controller
{
    private const SHEIKH_NEEDS_REVIEW = true;

    /** UI field -> column */
    private const FIELDS = ['title' => 'title', 'titleAr' => 'title_ar', 'subtitle' => 'subtitle', 'subtitleAr' => 'subtitle_ar',
        'author' => 'author', 'authorAr' => 'author_ar', 'publisher' => 'publisher', 'edition' => 'edition', 'language' => 'language',
        'dir' => 'dir', 'topic' => 'topic', 'level' => 'level', 'format' => 'format', 'pages' => 'pages', 'pageOffset' => 'page_offset',
        'fileSize' => 'file_size', 'file' => 'file', 'cover' => 'cover', 'scanned' => 'scanned', 'sheikhId' => 'sheikh_id',
        'downloadable' => 'downloadable', 'status' => 'status', 'featured' => 'featured', 'added' => 'added',
        'description' => 'description', 'chapters' => 'chapters'];
    /** columns that are NOT NULL and have a default */
    private const DEFAULTS = ['language' => 'Arabic', 'dir' => 'rtl', 'format' => 'PDF', 'pages' => 0, 'page_offset' => 0, 'file_size' => 0];

    private function me()
    {
        $u = Auth::user();
        abort_unless($u && $u->status === 'Active', 401, 'Unauthenticated.');
        abort_if($u->role === 'moderator', 403, 'You do not have access to books.');
        return $u;
    }

    private function staff($u): bool { return in_array($u->role, ['super_admin', 'editor'], true); }

    private function guard($u, ?string $sheikhId): void
    {
        if ($this->staff($u)) return;
        abort_unless($u->role === 'sheikh' && $sheikhId !== null && $u->sheikh_id === $sheikhId, 403, 'You do not have access to this book.');
    }

    private function out(Book $b): array
    {
        $hasFile = (bool) $b->file;
        $out = ['id' => $b->id, 'slug' => $b->slug, 'deleted' => $b->trashed()];
        foreach (self::FIELDS as $ui => $col) {
            $out[$ui] = $b->{$col};
        }
        foreach (['titleAr', 'subtitle', 'subtitleAr', 'author', 'authorAr', 'publisher', 'edition', 'topic', 'level', 'description'] as $k) {
            $out[$k] = $out[$k] ?? '';          // "cleared" must reach the screen
        }
        if (!$hasFile) {                        // the PDF is still only on the uploader's device: do not overwrite what it knows
            $out['pages'] = $out['fileSize'] = null;
        }
        return $out;
    }

    private function rules(bool $create = false): array
    {
        $text = 'sometimes|nullable|string|max:255';
        $path = ['sometimes', 'nullable', 'string', 'max:255', 'regex:/^(?!data:|javascript:|idb:|blob:)/i'];
        return [
            'title' => ($create ? 'required' : 'sometimes|required') . '|string|max:255',
            'titleAr' => $text, 'subtitle' => $text, 'subtitleAr' => $text, 'author' => $text, 'authorAr' => $text,
            'publisher' => $text, 'edition' => $text, 'topic' => $text, 'added' => 'sometimes|nullable|string|max:32',
            'language' => 'sometimes|nullable|string|max:32', 'level' => 'sometimes|nullable|string|max:32',
            'dir' => 'sometimes|nullable|in:rtl,ltr', 'format' => 'sometimes|nullable|string|max:16',
            'pages' => 'sometimes|nullable|integer|between:0,20000', 'pageOffset' => 'sometimes|nullable|integer|between:-2000,2000',
            'fileSize' => 'sometimes|nullable|integer|min:0', 'file' => $path, 'cover' => $path,
            'scanned' => 'sometimes|boolean', 'downloadable' => 'sometimes|boolean', 'featured' => 'sometimes|boolean',
            'sheikhId' => ['sometimes', 'nullable', 'string', 'max:96', Rule::exists('artists', 'id')->whereNull('deleted_at')],
            'status' => 'sometimes|in:Published,Draft',
            'description' => 'sometimes|nullable|string|max:5000',
            'chapters' => 'sometimes|nullable|array|max:500',
        ];
    }

    public function index(): JsonResponse
    {
        $u = $this->me();
        $q = Book::withTrashed()->orderBy('sort')->orderBy('title');
        if ($u->role === 'sheikh') $q->where('sheikh_id', $u->sheikh_id);
        return response()->json(['books' => $q->get()->map(fn ($b) => $this->out($b))->values()]);
    }

    public function store(Request $r): JsonResponse
    {
        $u = $this->me();
        $d = $r->validate(['id' => ['required', 'string', 'max:96', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'], 'slug' => 'sometimes|nullable|string|max:200'] + $this->rules(true));
        $this->guard($u, $d['sheikhId'] ?? null);
        $old = Book::withTrashed()->find($d['id']);
        if ($old) {     // the same create sent twice (page left before the answer arrived)
            if ($old->trashed() || $old->sheikh_id !== ($d['sheikhId'] ?? null) || $old->title !== $d['title']) {
                return response()->json(['message' => 'A book with this id already exists. Reload the page and try again.'], 409);
            }
            $old->update($this->clean($u, $d, $old));
            return response()->json($this->out($old->refresh()));
        }
        $base = Str::slug($d['slug'] ?? $d['title']) ?: 'book';
        for ($slug = $base, $n = 2; Book::withTrashed()->where('slug', $slug)->exists(); $n++) {
            $slug = "$base-$n";
        }
        $b = Book::create($this->clean($u, $d, null) + ['id' => $d['id'], 'slug' => $slug, 'sort' => (int) Book::withTrashed()->max('sort') + 1]);
        return response()->json($this->out($b->refresh()), 201);
    }

    public function update(Request $r, string $id): JsonResponse
    {
        $u = $this->me();
        $b = Book::withTrashed()->findOrFail($id);
        $this->guard($u, $b->sheikh_id);
        abort_if($b->trashed(), 409, 'This book is in the trash. Restore it first.');
        $d = $r->validate($this->rules());
        if (array_key_exists('sheikhId', $d)) $this->guard($u, $d['sheikhId']);
        $b->update($this->clean($u, $d, $b));
        return response()->json($this->out($b->refresh()));
    }

    public function destroy(string $id): JsonResponse
    {
        $u = $this->me();
        abort_unless($this->staff($u), 403, 'Only editors and super admins can delete books.');
        Book::findOrFail($id)->delete();
        return response()->json(['ok' => true]);
    }

    public function restore(string $id): JsonResponse
    {
        $u = $this->me();
        abort_unless($this->staff($u), 403, 'Only editors and super admins can restore books.');
        $b = Book::onlyTrashed()->findOrFail($id);
        $b->restore();
        return response()->json($this->out($b->refresh()));
    }

    /** PUT series/{id}/books/{book}: attach (at the end); fine if already attached */
    public function link(string $id, string $book): JsonResponse
    {
        [$a, $b] = $this->pair($id, $book);
        abort_if($a->trashed() || $b->trashed(), 409, 'Restore it from the trash first.');
        $q = DB::table('book_series')->where('album_id', $a->id);
        if (!(clone $q)->where('book_id', $b->id)->exists()) {
            DB::table('book_series')->insert(['album_id' => $a->id, 'book_id' => $b->id, 'sort' => (int) $q->max('sort') + 1]);
        }
        return response()->json(['ok' => true]);
    }

    public function unlink(string $id, string $book): JsonResponse
    {
        [$a, $b] = $this->pair($id, $book);
        DB::table('book_series')->where('album_id', $a->id)->where('book_id', $b->id)->delete();
        return response()->json(['ok' => true]);
    }

    private function pair(string $albumId, string $bookId): array
    {
        $u = $this->me();
        $a = Album::withTrashed()->findOrFail($albumId);
        $b = Book::withTrashed()->findOrFail($bookId);
        $this->guard($u, $a->artist_id);
        $this->guard($u, $b->sheikh_id);
        return [$a, $b];
    }

    private function clean($u, array $d, ?Book $old): array
    {
        $out = [];
        foreach (self::FIELDS as $ui => $col) {
            if (array_key_exists($ui, $d)) $out[$col] = $d[$ui];
        }
        foreach (self::DEFAULTS as $col => $v) {
            if (array_key_exists($col, $out) && $out[$col] === null) $out[$col] = $v;
        }
        if (!$old && !isset($out['status'])) $out['status'] = 'Draft';       // the column's default is Published
        if (!$this->staff($u)) {
            unset($out['featured']);
            if (self::SHEIKH_NEEDS_REVIEW && ($out['status'] ?? 'Draft') !== 'Draft') {
                abort_unless($out['status'] === $old?->status, 403, 'A review is required: save it as a draft and an editor will publish it.');
            }
        }
        return $out;
    }
}
