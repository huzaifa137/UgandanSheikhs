<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Comment extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    public function user() { return $this->belongsTo(User::class); }
    public function lecture() { return $this->belongsTo(Lecture::class)->withTrashed(); }

    protected function casts(): array
    {
        return ['reporters' => 'array'];
    }

    public function toClient(): array
    {
        // Some admin tables print these as HTML, so markup characters are swapped for look-alikes.
        $safe = fn (string $s) => strtr($s, ['<' => '‹', '>' => '›', '"' => '”']);

        return [
            'id' => (string) $this->id, 'parent' => $this->parent_id ? (string) $this->parent_id : null,
            'userId' => $this->user_id, 'user' => $safe($this->user->name), 'body' => $safe($this->body),
            'trackId' => $this->lecture->code, 'status' => $this->status, 'likes' => 0,
            'time' => $this->created_at->diffForHumans(),
        ];
    }
}
