<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{AuditLog, Book, Series, Sheikh, Topic};
use App\Support\{ImageUpload, Permissions};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class BookController extends Controller
{
    /** POST creates a book from its PDF. PUT changes single fields. */
    public function save(Request $request, ?string $code = null)
    {
        $staff = $this->staff($request);
        $book = $code ? $this->find($request, $code) : new Book(['code' => 'bk-'.Str::lower(Str::random(10))]);
        $need = $code ? 'sometimes' : 'required';
        $text = ['sometimes', 'nullable', 'string', 'max:191'];

        $data = $request->validate([
            'title' => [$need, 'string', 'min:2', 'max:191'],
            'sheikhId' => [$need, Rule::exists('sheikhs', 'code')->whereNull('deleted_at')],
            'topic' => ['sometimes', 'nullable', Rule::exists('topics', 'name')],
            'titleAr' => $text, 'author' => $text, 'publisher' => $text,
            'language' => ['sometimes', 'string', 'max:30'],
            'level' => ['sometimes', 'string', 'max:30'],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'pages' => [$need, 'integer', 'between:1,20000'],
            'pageOffset' => ['sometimes', 'integer', 'between:-500,500'],
            'status' => ['sometimes', Rule::in(['Draft', 'Published'])],
            'downloadable' => ['sometimes', 'boolean'],
            'featured' => ['sometimes', 'boolean'],
            'cover' => ['sometimes', 'nullable', 'string'],
            'seriesId' => ['sometimes', 'nullable', 'string'],
            'pdf' => [$code ? 'prohibited' : 'required', 'file', 'extensions:pdf', 'mimes:pdf', 'max:61440'],
        ]);

        if (isset($data['sheikhId'])) {
            abort_if($staff->role === 'sheikh' && $data['sheikhId'] !== $staff->sheikh_ref, 403);
            $book->sheikh_id = Sheikh::where('code', $data['sheikhId'])->value('id');
        }
        if (array_key_exists('topic', $data)) {
            $book->topic_id = Topic::where('name', $data['topic'])->value('id');
        }
        $book->fill(collect($data)->only(['title', 'language', 'level', 'description', 'pages', 'pageOffset', 'status', 'downloadable'])->all());
        foreach (['titleAr', 'author', 'publisher'] as $field) {
            if (array_key_exists($field, $data)) {
                $book->$field = (string) $data[$field];
            }
        }
        if (isset($data['featured']) && $staff->role !== 'sheikh') {
            $book->featured = $data['featured'];
        }
        if (str_starts_with($data['cover'] ?? '', 'data:')) {
            $book->cover = ImageUpload::store($data['cover'], 'books', 'cover');
        }
        if ($file = $request->file('pdf')) {
            $book->fileSize = $file->getSize();
            $book->file_path = $file->store('books', 'local');
        }
        $book->save();

        $series = Series::where('code', $data['seriesId'] ?? '')->where('sheikh_id', $book->sheikh_id)->first();
        $series?->update(['book_ids' => array_values(array_unique([...($series->book_ids ?? []), $book->code]))]);
        AuditLog::record($staff, $code ? 'Edited' : 'Created', 'book', $book->title, '', $book->code);

        return response()->json(['ok' => true, 'id' => $book->code], $code ? 200 : 201);
    }

    public function destroy(Request $request, string $code)
    {
        $staff = $this->staff($request, 'books.manage');
        $book = $this->find($request, $code);
        if (! $book->trashed()) {
            $book->update(['deleted_by' => $staff->name]);
            $book->delete();
            AuditLog::record($staff, 'Deleted', 'book', $book->title, 'Moved to trash', $code);
        }

        return response()->json(['ok' => true]);
    }

    public function restore(Request $request, string $code)
    {
        $staff = $this->staff($request, 'trash.restore');
        $book = $this->find($request, $code);
        $book->deleted_by = null;
        $book->restore();
        AuditLog::record($staff, 'Restored', 'book', $book->title, '', $code);

        return response()->json(['ok' => true]);
    }

    public function purge(Request $request, string $code)
    {
        $staff = $this->staff($request);
        abort_unless($staff->role === Permissions::SUPER, 403);
        $book = $this->find($request, $code);
        abort_unless($book->trashed(), 409);
        AuditLog::record($staff, 'Deleted forever', 'book', $book->title, '', $code);
        [$pdf, $cover] = [$book->file_path, $book->cover];
        $book->forceDelete();
        Storage::disk('local')->delete($pdf);
        ImageUpload::delete($cover);

        return response()->json(['ok' => true]);
    }

    private function staff(Request $request, string $ability = 'books.manage')
    {
        $staff = $request->attributes->get('staff');
        abort_unless(Permissions::can($staff->role, $ability), 403);

        return $staff;
    }

    private function find(Request $request, string $code): Book
    {
        $book = Book::withTrashed()->where('code', $code)->firstOrFail();
        $staff = $request->attributes->get('staff');
        abort_if($staff->role === 'sheikh' && $book->sheikh->code !== $staff->sheikh_ref, 403);

        return $book;
    }
}
