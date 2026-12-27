<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Pictures arrive from the admin as data URLs (already shrunk in the browser) and are checked here. */
class ImageUpload
{
    private const TYPES = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];

    private const MAX_BYTES = 2 * 1024 * 1024;

    public static function store(string $dataUrl, string $folder, string $field): string
    {
        $bytes = preg_match('#^data:image/(jpeg|png|webp);base64,#', $dataUrl, $m)
            ? base64_decode(substr($dataUrl, strlen($m[0])), true) : false;
        $info = $bytes ? @getimagesizefromstring($bytes) : false;

        if (! $info || ! isset(self::TYPES[$info[2]]) || strlen($bytes) > self::MAX_BYTES || max($info[0], $info[1]) > 3000) {
            throw ValidationException::withMessages([$field => 'Use a PNG, JPG or WebP image up to 2 MB.']);
        }

        $path = $folder.'/'.Str::uuid().'.'.self::TYPES[$info[2]];
        Storage::disk('uploads')->put($path, $bytes);

        return "uploads/$path";
    }

    /** Removes an uploaded picture. Bundled pictures under img/ are never touched. */
    public static function delete(?string $path): void
    {
        if ($path && str_starts_with($path, 'uploads/')) {
            Storage::disk('uploads')->delete(substr($path, 8));
        }
    }
}
