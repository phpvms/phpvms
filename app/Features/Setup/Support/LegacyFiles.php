<?php

declare(strict_types=1);

namespace App\Features\Setup\Support;

/**
 * Removes what a 7.0 install leaves behind when the new files are copied over it.
 * Runs before the application boots, so it must not use facades or helpers.
 */
final class LegacyFiles
{
    /**
     * @param  array<string, list<string>>|null $shipped path => accepted hashes, for tests
     * @return list<string>                     old files that are still there and need the owner
     */
    public static function clean(string $basePath, ?array $shipped = null): array
    {
        $cache = $basePath.'/bootstrap/cache/';

        // The 7.0 package cache names providers that no longer exist. All of these are rebuilt on demand.
        if (is_file($cache.'packages.php') && str_contains((string) file_get_contents($cache.'packages.php'), 'santigarcor/laratrust')) {
            foreach (['packages', 'services', 'config', 'routes-v7', 'events'] as $name) {
                @unlink($cache.$name.'.php');
            }
        }

        $blocked = [];

        $shipped ??= require dirname(__DIR__, 4).'/bootstrap/v7-files.php';

        foreach ($shipped as $path => $hashes) {
            $file = $basePath.'/'.$path;

            if (!is_file($file)) {
                continue;
            }

            // Only an unchanged release file is deleted; FTP text mode may have changed the line ends.
            $hash = hash('sha256', str_replace("\r\n", "\n", (string) file_get_contents($file)));

            if (in_array($hash, $hashes, true)) {
                @unlink($file);
            }

            clearstatcache(true, $file);

            if (is_file($file)) {
                $blocked[] = $path;
            }
        }

        return $blocked;
    }
}
