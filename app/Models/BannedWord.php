<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BannedWord extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    /** Whole words only, so a banned word does not catch a longer innocent one. */
    public static function foundIn(string $text): bool
    {
        return self::pluck('word')->contains(
            fn ($w) => preg_match('/(?<![\p{L}\p{N}])'.preg_quote($w, '/').'(?![\p{L}\p{N}])/iu', $text) === 1
        );
    }
}
