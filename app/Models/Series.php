<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Series extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    protected $table = 'series';

    public function sheikh(): BelongsTo
    {
        return $this->belongsTo(Sheikh::class)->withTrashed();
    }

    public function topic(): BelongsTo
    {
        return $this->belongsTo(Topic::class)->withTrashed();
    }

    protected function casts(): array
    {
        return ['book_ids' => 'array', 'featured' => 'boolean', 'year' => 'integer'];
    }
}
