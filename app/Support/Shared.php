<?php

namespace App\Support;

use App\Models\{Lecture, OfficialCollection, Setting, Staff, Warning};

/** Admin choices handed to the page scripts (window.SHARED). */
class Shared
{
    public const SECTIONS = ['branding', 'uploads', 'audio', 'email', 'maintenance', 'security', 'moderation'];

    /** Listeners (and guests) get only what changes their pages. */
    public static function forListeners(): array
    {
        $live = Lecture::live()->pluck('code')->all();

        return [
            'settings' => (object) array_filter(['branding' => Setting::read('branding'), 'maintenance' => Setting::read('maintenance')]),
            'featured' => Setting::read('featured'),
            'collections' => self::collections(fn (array $c) => ['items' => array_values(array_intersect($c['items'], $live))] + $c),
        ];
    }

    public static function forStaff(Staff $staff): array
    {
        return [
            'settings' => (object) Setting::whereIn('key', self::SECTIONS)->get()->pluck('value', 'key')->all(),
            'featured' => Setting::read('featured'),
            'collections' => self::collections(),
            'warnings' => Permissions::can($staff->role, 'users.view')
                ? Warning::with('user')->latest('id')->limit(1000)->get()->map->toClient()->all() : [],
        ];
    }

    private static function collections(?callable $map = null): array
    {
        $rows = OfficialCollection::orderBy('id')->get()->map->toClient();

        return ($map ? $rows->map($map) : $rows)->all();
    }
}
