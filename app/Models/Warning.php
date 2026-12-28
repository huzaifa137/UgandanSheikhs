<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Warning extends Model
{
    protected $guarded = ['id'];

    public function user() { return $this->belongsTo(User::class); }

    public function toClient(): array
    {
        $safe = fn (string $s) => strtr($s, ['<' => '‹', '>' => '›', '"' => '”']);

        return [
            'id' => $this->id, 'at' => $this->created_at->toIso8601String(), 'userId' => (string) $this->user_id,
            'user' => $safe($this->user->name), 'reason' => $this->message, 'by' => $this->staff_name,
            'ref' => (string) $this->comment_id,
        ];
    }
}
