<?php

namespace App\Support;

/** Reads the icon set from public/js/icons.js, so Blade and JavaScript share one source. */
class Icons
{
    private static ?array $icons = null;

    public static function all(): array
    {
        if (self::$icons === null) {
            preg_match_all('/(\w+):\s*`(<svg.*?<\/svg>)`/s', file_get_contents(public_path('js/icons.js')), $m);
            self::$icons = array_combine($m[1], $m[2]);
        }

        return self::$icons;
    }

    public static function svg(string $name): string
    {
        return self::all()[$name] ?? throw new \InvalidArgumentException("Unknown icon: $name");
    }
}
