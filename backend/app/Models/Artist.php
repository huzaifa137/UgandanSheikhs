<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** A sheikh. Ids are permanent text slugs ("ssenjala"): phones store likes/history by id. */
class Artist extends Model
{
    use SoftDeletes;

    public $incrementing = false;
    protected $keyType = 'string';
    protected $guarded = [];
    protected $casts = ['verified' => 'boolean'];
}
