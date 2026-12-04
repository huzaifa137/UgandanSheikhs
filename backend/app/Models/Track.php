<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** A lecture (the app calls it "track" in code). Ids are permanent text ("trk-53"). */
class Track extends Model
{
    use SoftDeletes;

    public $incrementing = false;
    protected $keyType = 'string';
    protected $guarded = [];
    protected $casts = ['downloadable' => 'boolean', 'explicit' => 'boolean', 'duration' => 'integer', 'year' => 'integer',
        'book_ref' => 'array', 'sync_points' => 'array'];
    /* publish_at is deliberately NOT cast: it is stored as a UTC "Y-m-d H:i:s" string, the form catalog:export compares. */
}
