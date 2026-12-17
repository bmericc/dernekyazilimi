<?php

namespace App\Modules;

/**
 * Module switches saved from the admin panel.
 *
 * Modules are registered while the application boots, before the database can
 * be used, so the switches live in a small JSON file ({"<module>": true|false}).
 * A module listed there ignores its MODULE_* environment variable.
 */
class ModuleOverrides
{
    /**
     * @return array<string, bool>
     */
    public static function read(?string $path): array
    {
        if (! $path || ! is_file($path)) {
            return [];
        }

        $data = json_decode((string) file_get_contents($path), true);

        return is_array($data) ? array_map('boolval', array_filter($data, 'is_scalar')) : [];
    }

    /**
     * @param  array<string, bool>  $overrides
     */
    public static function write(string $path, array $overrides): void
    {
        $temporary = $path.'.'.bin2hex(random_bytes(4)).'.tmp';

        file_put_contents($temporary, json_encode($overrides, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n", LOCK_EX);
        rename($temporary, $path);
    }

    /**
     * Module configuration with the saved switches applied (locked modules stay on).
     */
    public static function apply(array $modules, ?string $path): array
    {
        foreach (self::read($path) as $name => $enabled) {
            if (isset($modules[$name]) && ! ($modules[$name]['locked'] ?? false)) {
                $modules[$name]['enabled'] = $enabled;
            }
        }

        return $modules;
    }
}
