<?php

namespace App\Http\Controllers;

use App\Models\Book;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BookFileController extends Controller
{
    /** For the reader. Range requests work, so it can fetch a large PDF in parts. */
    public function read(string $code)
    {
        return response()->file(Storage::disk('local')->path($this->book($code)->file_path), ['Content-Disposition' => 'inline']);
    }

    public function download(string $code)
    {
        $book = $this->book($code);
        abort_unless($book->downloadable, 403);
        $book->increment('downloads');

        return Storage::disk('local')->download($book->file_path, (Str::slug($book->title) ?: $code).'.pdf');
    }

    private function book(string $code): Book
    {
        return Book::live()->where('code', $code)->firstOrFail();
    }
}
