<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Book extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    public function sheikh() { return $this->belongsTo(Sheikh::class)->withTrashed(); }
    public function topic() { return $this->belongsTo(Topic::class)->withTrashed(); }

    public function scopeLive(Builder $q): void
    {
        $q->where('status', 'Published')
            ->whereHas('sheikh', fn ($s) => $s->where('status', 'Published')->whereNull('deleted_at'));
    }

    protected function casts(): array
    {
        return ['downloadable' => 'boolean', 'featured' => 'boolean'];
    }
}
