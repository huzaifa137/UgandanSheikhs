<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Lecture extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    public function sheikh() { return $this->belongsTo(Sheikh::class)->withTrashed(); }
    public function series() { return $this->belongsTo(Series::class); }
    public function topic() { return $this->belongsTo(Topic::class)->withTrashed(); }

    /** What listeners may hear. A scheduled lecture goes live by time alone, so no cron job is needed. */
    public function scopeLive(Builder $q): void
    {
        $q->whereNotNull('audio_path')
            ->whereHas('sheikh', fn ($s) => $s->where('status', 'Published')->whereNull('deleted_at'))
            ->where(fn ($w) => $w->where('status', 'Published')
                ->orWhere(fn ($x) => $x->where('status', 'Scheduled')->where('publish_at', '<=', now())));
    }

    protected function casts(): array
    {
        return ['publish_at' => 'datetime', 'downloadable' => 'boolean', 'featured' => 'boolean'];
    }
}
