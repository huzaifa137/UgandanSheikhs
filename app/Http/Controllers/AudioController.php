<?php

namespace App\Http\Controllers;

use App\Models\Lecture;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AudioController extends Controller
{
    /** The file response answers Range requests, which is what makes seeking work. */
    public function stream(string $code)
    {
        return response()->file(Storage::disk('local')->path($this->lecture($code)->audio_path));
    }

    public function download(string $code)
    {
        $lecture = $this->lecture($code);
        abort_unless($lecture->downloadable, 403);
        $lecture->increment('downloads');
        $name = (Str::slug($lecture->title) ?: $code).'.'.pathinfo($lecture->audio_path, PATHINFO_EXTENSION);

        return Storage::disk('local')->download($lecture->audio_path, $name);
    }

    private function lecture(string $code): Lecture
    {
        return Lecture::live()->where('code', $code)->firstOrFail();
    }
}
