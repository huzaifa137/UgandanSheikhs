<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** A lecture series (the app calls it "album" in code, "series" on screen). Ids are permanent text ("alb-21"). */
class Album extends Model
{
    use SoftDeletes;

    public $incrementing = false;
    protected $keyType = 'string';
    protected $guarded = [];
    protected $casts = ['year' => 'integer'];
}
