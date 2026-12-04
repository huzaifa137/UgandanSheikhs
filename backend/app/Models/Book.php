<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** A book. Ids are permanent text ("book-1"): phones store bookmarks and notes by id. */
class Book extends Model
{
    use SoftDeletes;

    public $incrementing = false;
    protected $keyType = 'string';
    protected $guarded = [];
    protected $casts = ['downloadable' => 'boolean', 'featured' => 'boolean', 'scanned' => 'boolean', 'chapters' => 'array',
        'pages' => 'integer', 'page_offset' => 'integer', 'file_size' => 'integer'];
}
