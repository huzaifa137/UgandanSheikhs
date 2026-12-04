<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/** Reads stored admin settings (over the defaults). One query per request is plenty. */
class AdminSettings
{
    private static ?array $cache = null;

    public static function all(): array
    {
        if (self::$cache !== null) return self::$cache;
        $out = SettingsSchema::defaults();
        foreach (DB::table('admin_settings')->get() as $row) {
            $v = json_decode($row->value, true);
            if (isset($out[$row->section]) && is_array($v)) $out[$row->section] = array_merge($out[$row->section], $v);
        }
        return self::$cache = $out;
    }

    public static function forget(): void { self::$cache = null; }

    /** sheikh accounts may only save drafts while this is on (Settings → Uploads → "Review before publishing") */
    public static function requireReview(): bool { return (bool) (self::all()['uploads']['requireReview'] ?? true); }

    public static function minPassword(): int { return max(10, (int) (self::all()['security']['minPassword'] ?? 10)); }
}
