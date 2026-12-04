<?php

namespace App\Services;

use InvalidArgumentException;

/**
 * The one list of admin settings: sections, fields, limits. Plain PHP (no Laravel) so `php backend/tests/settings_schema.php` can run it.
 * Unknown sections/fields are refused, values are clamped by REFUSING (never silently changed), so what is stored is always valid.
 * Keep the defaults in step with SETTING_DEFAULTS in artistcamp/js/admin-core.js. Only ADD fields (schema is forever).
 */
class SettingsSchema
{
    public const EMAIL_IDS = ['welcome', 'reset', 'warning', 'report', 'published', 'summary'];
    public const FORMATS = ['mp3', 'm4a', 'wav', 'flac', 'ogg', 'aac', 'opus'];

    public static function sections(): array
    {
        return ['branding', 'uploads', 'audio', 'maintenance', 'security', 'email', 'moderation'];
    }

    public static function defaults(): array
    {
        return [
            'branding' => ['siteName' => 'Ugandan Sheikhs', 'tagline' => "Lectures, series and books from Uganda's sheikhs", 'supportEmail' => 'support@ugandansheikhs.dev', 'logo' => ''],
            'uploads' => ['maxAudioMB' => 200, 'maxPdfMB' => 60, 'maxImageMB' => 5, 'audioFormats' => ['mp3', 'm4a', 'wav', 'flac', 'ogg'], 'requireReview' => true],
            'audio' => ['bitrate' => 128, 'lowBandwidth' => true, 'normalize' => true, 'mono' => false, 'downloadQuality' => 'standard'],
            'maintenance' => ['on' => false, 'title' => "We'll be right back", 'message' => 'Ugandan Sheikhs is being updated. Please check back shortly.', 'until' => '', 'allowAdmins' => true],
            'security' => ['timeoutMin' => 30, 'trashDays' => 30, 'confirmDestructive' => true, 'minPassword' => 10],
            'email' => ['templates' => []],
            'moderation' => ['autoHideAfter' => 5, 'profanityFilter' => true],
        ];
    }

    private static function fail(string $m): never { throw new InvalidArgumentException($m); }

    private static function str(array $in, string $k, int $min, int $max, string $label): string
    {
        $v = $in[$k] ?? null;
        if (!is_string($v)) self::fail("$label must be text.");
        $v = trim($v);
        $len = function_exists('mb_strlen') ? mb_strlen($v) : strlen($v);
        if ($len < $min || $len > $max) self::fail($min > 0 ? "$label must be $min to $max characters." : "$label can be at most $max characters.");
        return $v;
    }

    private static function int(array $in, string $k, int $min, int $max, string $label): int
    {
        $v = $in[$k] ?? null;
        if (is_string($v) && preg_match('/^\d+$/', $v)) $v = (int) $v;
        if (!is_int($v) || $v < $min || $v > $max) self::fail("$label must be a whole number from $min to $max.");
        return $v;
    }

    private static function bool(array $in, string $k, string $label): bool
    {
        if (!array_key_exists($k, $in) || !is_bool($in[$k])) self::fail("$label must be on or off.");
        return $in[$k];
    }

    /** Returns the CLEAN section (every field present) for a full or partial patch merged over $current. Throws InvalidArgumentException with a message fit for the screen. */
    public static function clean(string $section, array $patch, array $current = []): array
    {
        if (!in_array($section, self::sections(), true)) self::fail('Unknown settings section.');
        $d = self::defaults()[$section];
        $unknown = array_diff(array_keys($patch), array_keys($d));
        if ($unknown) self::fail('Unknown setting: ' . reset($unknown) . '.');
        $in = array_merge($d, $current, $patch);

        switch ($section) {
            case 'branding':
                $mail = trim((string) ($in['supportEmail'] ?? ''));
                if ($mail !== '' && (strlen($mail) > 190 || !filter_var($mail, FILTER_VALIDATE_EMAIL))) self::fail('Enter a valid support email.');
                $logo = (string) ($in['logo'] ?? '');
                // only a small raster image carried inline (or nothing): never svg, never a script URL
                if ($logo !== '' && (strlen($logo) > 400000 || !preg_match('#^data:image/(png|jpeg|webp|gif);base64,[A-Za-z0-9+/=]+$#', $logo))) self::fail('The logo must be a small PNG, JPG, WebP or GIF image.');
                return ['siteName' => self::str($in, 'siteName', 2, 80, 'The platform name'), 'tagline' => self::str($in, 'tagline', 0, 160, 'The tagline'), 'supportEmail' => $mail, 'logo' => $logo];

            case 'uploads':
                $f = $in['audioFormats'] ?? null;
                if (!is_array($f) || !$f || array_diff($f, self::FORMATS)) self::fail('Allow at least one known audio format.');
                return ['maxAudioMB' => self::int($in, 'maxAudioMB', 1, 2000, 'The audio limit'), 'maxPdfMB' => self::int($in, 'maxPdfMB', 1, 500, 'The PDF limit'), 'maxImageMB' => self::int($in, 'maxImageMB', 1, 50, 'The image limit'),
                    'audioFormats' => array_values(array_unique($f)), 'requireReview' => self::bool($in, 'requireReview', 'Review before publishing')];

            case 'audio':
                $q = $in['downloadQuality'] ?? '';
                if (!in_array($q, ['standard', 'high', 'original'], true)) self::fail('Unknown download quality.');
                return ['bitrate' => self::int($in, 'bitrate', 16, 320, 'The bitrate'), 'lowBandwidth' => self::bool($in, 'lowBandwidth', 'Low-bandwidth mode'), 'normalize' => self::bool($in, 'normalize', 'Normalise volume'), 'mono' => self::bool($in, 'mono', 'Mono'), 'downloadQuality' => $q];

            case 'maintenance':
                $until = trim((string) ($in['until'] ?? ''));
                if ($until !== '' && strtotime($until) === false) self::fail('The "back at" time is not a valid date.');
                return ['on' => self::bool($in, 'on', 'Maintenance mode'), 'title' => self::str($in, 'title', 1, 100, 'The title'), 'message' => self::str($in, 'message', 0, 500, 'The message'), 'until' => $until, 'allowAdmins' => self::bool($in, 'allowAdmins', 'Let admins in')];

            case 'security':
                return ['timeoutMin' => self::int($in, 'timeoutMin', 0, 1440, 'The sign-out time'), 'trashDays' => self::int($in, 'trashDays', 0, 365, 'The trash days'), 'confirmDestructive' => self::bool($in, 'confirmDestructive', 'Confirm destructive actions'), 'minPassword' => self::int($in, 'minPassword', 8, 64, 'The password length')];

            case 'email':
                $t = $in['templates'] ?? [];
                if (!is_array($t)) self::fail('Email templates are malformed.');
                $out = [];
                foreach ($t as $id => $row) {
                    if (!in_array($id, self::EMAIL_IDS, true) || !is_array($row)) self::fail('Unknown email template.');
                    $out[$id] = ['subject' => self::str($row, 'subject', 1, 200, 'The subject'), 'body' => self::str($row, 'body', 1, 5000, 'The message')];
                }
                return ['templates' => $out];

            case 'moderation':
                return ['autoHideAfter' => self::int($in, 'autoHideAfter', 0, 100, 'Auto-hide after'), 'profanityFilter' => self::bool($in, 'profanityFilter', 'Profanity filter')];
        }
        self::fail('Unknown settings section.');
    }
}
