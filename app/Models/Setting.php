<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One row per section of the admin settings, plus "featured" for the homepage lists. */
class Setting extends Model
{
    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['value' => 'array'];
    }

    public static function read(string $key): ?array
    {
        return self::find($key)?->value;
    }
}
