<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** A topic (Fiqh, Aqeedah, Seerah…). The id IS the web address (slug) and is permanent. Table: genres. */
class Genre extends Model
{
    use SoftDeletes;

    public $incrementing = false;
    protected $keyType = 'string';
    protected $guarded = [];
}
