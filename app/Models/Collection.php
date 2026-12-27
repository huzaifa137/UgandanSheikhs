<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A listener's private playlist. */
class Collection extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['items' => 'array'];
    }
}
