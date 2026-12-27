<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ListenerItem extends Model
{
    protected $guarded = ['id'];

    /** What the pages get as window.ME, newest first. */
    public static function forClient(?User $user): ?array
    {
        if (! $user) {
            return null;
        }
        $rows = self::where('user_id', $user->id)->latest('updated_at')->latest('id')->get()->groupBy('kind');

        return [
            'id' => $user->id,
            'likes' => $rows->get('like', collect())->pluck('ref')->all(),
            'follows' => $rows->get('follow', collect())->pluck('ref')->all(),
            'history' => $rows->get('history', collect())->take(200)
                ->map(fn ($r) => ['id' => $r->ref, 'pos' => $r->position, 'at' => $r->updated_at->toIso8601String()])->values()->all(),
        ];
    }
}
