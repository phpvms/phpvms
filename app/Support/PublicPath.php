<?php

declare(strict_types=1);

namespace App\Support;

use FilesystemIterator;
use Illuminate\Contracts\Foundation\Application as ApplicationContract;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Foundation\Bootstrap\LoadEnvironmentVariables;
use Illuminate\Support\Env;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use SplFileInfo;

/**
 * The web root of a split layout: `public_html/` next to the `phpvms/` folder.
 *
 * The web server's index.php knows that folder. Cron and artisan do not, so a
 * web request remembers it, and the release's public files are copied there.
 */
final class PublicPath
{
    // Belong to the site owner, not to the release.
    private const array OWNER_FILES = ['.htaccess', '.user.ini', 'php.ini'];

    // The web root of the request being served.
    private static ?string $served = null;

    /**
     * Point public_path() at the web root for cron, artisan and a second app.
     */
    public static function apply(Application $app): void
    {
        if (!$app->runningInConsole()) {
            // config:cache boots a second app during a web request, without index.php.
            if (self::$served !== null) {
                $app->usePublicPath(self::$served);
            }

            return;
        }

        // Before the config loads: it calls public_path().
        $app->afterBootstrapping(LoadEnvironmentVariables::class, static function (Application $app): void {
            $path = Env::get('PHPVMS_PUBLIC_PATH') ?: self::remembered($app) ?: self::guess($app->basePath());

            if ($path !== null) {
                $app->usePublicPath($path);
            }
        });

        // A cached config skips .env, but keeps the override.
        $app->afterBootstrapping(LoadConfiguration::class, static function (Application $app): void {
            if (filled($path = $app->make('config')->get('app.public_path'))) {
                $app->usePublicPath($path);
            }
        });
    }

    /**
     * Remember the web root, and copy the release's public files there when the release changed.
     *
     * @param int $retryAfter seconds to leave a copy that did not finish before the next try
     */
    public static function sync(ApplicationContract $app, int $retryAfter = 0): void
    {
        $own = $app->basePath('public');
        $public = $app->publicPath();
        self::$served = $public;
        $state = self::state($app);

        if (realpath($public) === realpath($own)) {
            // Only worth recording when cron would otherwise pick another folder.
            if (($state['path'] ?? $own) !== $own || ($state === [] && self::guess($app->basePath()) !== null)) {
                self::save($app, ['path' => $own]);
            }

            return;
        }

        // Vite writes its manifest on every build, so its time tells one release from another.
        $release = (string) @filemtime($own.'/build/manifest.json');

        if (($state['path'] ?? null) === $public && ($state['published'] ?? null) === $release) {
            return;
        }

        if (($state['path'] ?? null) === $public && time() - ($state['tried'] ?? 0) < $retryAfter) {
            return;
        }

        // Saved first, so cron has the folder even when the copy fails.
        self::save($app, ['path' => $public, 'tried' => time()]);
        self::publish($app, $public);
        self::save($app, ['path' => $public, 'published' => $release]);
    }

    /**
     * Copy the changed public files. Nothing is deleted.
     */
    private static function publish(ApplicationContract $app, string $to): void
    {
        $from = $app->basePath('public');
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($from, FilesystemIterator::SKIP_DOTS));

        /** @var SplFileInfo $file */
        foreach ($files as $file) {
            $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($from) + 1));
            $target = $to.'/'.$relative;

            if ($file->isLink()
                || str_starts_with($relative, 'uploads/')
                || str_starts_with($relative, 'storage/')
                || in_array($file->getFilename(), self::OWNER_FILES, true)
                // Last, below: it must not run ahead of the files it serves.
                || $relative === 'index.php') {
                continue;
            }

            if (is_file($target) && filesize($target) === $file->getSize() && md5_file($target) === md5_file($file->getPathname())) {
                continue;
            }

            if (!self::copy($file->getPathname(), $target)) {
                throw new RuntimeException('Could not copy '.$relative.' to '.$to.'. Make that folder writable.');
            }
        }

        self::publishIndex($app, $to);
    }

    /**
     * Replace the web root's index.php, but only with one that still finds this install.
     */
    private static function publishIndex(ApplicationContract $app, string $to): void
    {
        $source = $app->basePath('public/index.php');
        $target = $to.'/index.php';

        if (!is_file($source)) {
            return;
        }

        if (is_file($target)) {
            // The same rule as public/index.php.
            $base = is_file($to.'/../bootstrap/app.php') ? $to.'/..' : $to.'/../phpvms';

            if (md5_file($target) === md5_file($source) || realpath($base) !== realpath($app->basePath())) {
                return;
            }

            // The owner may have changed it, so it is only replaced once a copy is safe.
            $backup = $app->storagePath('app/web-root-backups/index.php.'.md5_file($target));

            if (!is_file($backup) && !self::copy($target, $backup)) {
                return;
            }
        }

        if (!self::copy($source, $target)) {
            throw new RuntimeException('Could not copy index.php to '.$to.'. Make that folder writable.');
        }
    }

    /**
     * Renamed into place so a request never gets half a file.
     */
    private static function copy(string $from, string $to): bool
    {
        if (!is_dir(dirname($to))) {
            @mkdir(dirname($to), 0755, true);
        }

        $temp = $to.'.'.getmypid().'.tmp';

        if (@copy($from, $temp) && @rename($temp, $to)) {
            return true;
        }

        @unlink($temp);

        return false;
    }

    private static function remembered(ApplicationContract $app): ?string
    {
        $path = self::state($app)['path'] ?? null;

        return is_string($path) && is_dir($path) ? $path : null;
    }

    /**
     * `../public_html`, when its index.php loads this folder. For a console upgrade before any web request.
     */
    private static function guess(string $basePath): ?string
    {
        $dir = dirname($basePath).'/public_html';
        // Silenced: open_basedir may keep a site out of the parent folder.
        $index = @is_file($dir.'/index.php') ? (string) @file_get_contents($dir.'/index.php') : '';

        return str_contains($index, 'app.php') && str_contains($index, basename($basePath)) ? $dir : null;
    }

    /**
     * @return array{path?: string, published?: string, tried?: int}
     */
    private static function state(ApplicationContract $app): array
    {
        $file = $app->storagePath('framework/phpvms-public.json');
        $data = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;

        return is_array($data) ? $data : [];
    }

    /**
     * @param array{path: string, published?: string, tried?: int} $data
     */
    private static function save(ApplicationContract $app, array $data): void
    {
        file_put_contents($app->storagePath('framework/phpvms-public.json'), json_encode($data), LOCK_EX);
    }
}
