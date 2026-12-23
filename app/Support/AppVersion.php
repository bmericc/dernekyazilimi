<?php

namespace App\Support;

/**
 * The software's own release number (not Laravel's), read from composer.json
 * so there is one place to bump it at each release.
 */
final class AppVersion
{
    private static ?string $version = null;

    public static function current(): string
    {
        if (self::$version !== null) {
            return self::$version;
        }

        $composer = json_decode((string) file_get_contents(base_path('composer.json')), true);

        return self::$version = (string) ($composer['version'] ?? '0.0.0');
    }
}
