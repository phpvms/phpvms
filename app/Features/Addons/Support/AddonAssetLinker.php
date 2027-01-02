<?php

declare(strict_types=1);

namespace App\Features\Addons\Support;

use Closure;
use FilesystemIterator;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;
use Symfony\Component\Filesystem\Path;

/**
 * Manages per-addon public asset symlinks: {addon}/public → storage/app/public/ext/{lower-name},
 * served through the public/storage link as /storage/ext/{lower-name}.
 *
 * Links are created at install/enable and rebuilt by `addons:relink` after a
 * deploy or container restart (ephemeral filesystems drop the symlinks).
 */
class AddonAssetLinker
{
    public function __construct(
        private readonly string $assetsBase,
    ) {}

    /**
     * Resolve the assets base from config when constructed via the container.
     */
    public static function fromConfig(): self
    {
        return new self(self::assetsPath());
    }

    /**
     * Absolute path of the directory the addon links are created in.
     */
    public static function assetsPath(): string
    {
        return rtrim((string) config('addons.paths.assets', storage_path('app/public/ext')), '/');
    }

    /**
     * Symlink {addonPath}/public to {assetsBase}/{name}. Idempotent: replaces
     * an existing link, and removes it when the addon ships no public/.
     *
     * @param (Closure(string): mixed)|null $onMoved told where a real folder that was in the way now is
     */
    public function link(string $name, string $addonPath, ?Closure $onMoved = null): void
    {
        $source = realpath($addonPath.'/public');
        $target = $this->target($name);

        if ($source === false || !is_dir($source)) {
            // A version that dropped public/ must not leave the previous link
            // dangling, but a real directory of that name is not ours to delete.
            if (is_link($target) && !unlink($target)) {
                throw new RuntimeException('Failed to remove addon asset link: '.$target);
            }

            return;
        }

        // A copy or upload can turn the link into a folder with files in it.
        // One look, not is_dir() and is_link(): another relink can swap the link in between.
        if (@filetype($target) === 'dir') {
            $moved = self::moveAside($target);

            if ($onMoved instanceof Closure) {
                $onMoved($moved);
            }
        } else {
            $this->unlink($name);
        }

        File::ensureDirectoryExists($this->assetsBase);

        // Relative, so the link survives the install being moved or synced to another path.
        $base = realpath($this->assetsBase) ?: $this->assetsBase;

        if (!symlink(self::relativePath($base, $source), $target)) {
            throw new RuntimeException('Failed to create addon asset symlink: '.$target);
        }
    }

    /**
     * Rename a folder that is in the way of a link into storage/app, which the web cannot reach.
     *
     * @return string the new path
     */
    public static function moveAside(string $path): string
    {
        $to = storage_path('app/'.basename($path).'-old-'.date('Ymd-His'));

        // No copy-and-delete when the rename fails (other disk): the files stay where they are.
        if (!@rename($path, $to)) {
            throw new RuntimeException(__('filament.maintenance_folder_move_failed', ['path' => $path, 'to' => $to]));
        }

        Log::warning('Moved a folder that was in the way of a link', ['from' => $path, 'to' => $to]);

        return $to;
    }

    /**
     * Remove the symlink for an addon if present.
     */
    public function unlink(string $name): void
    {
        $target = $this->target($name);

        if (is_link($target) || is_file($target)) {
            if (!unlink($target)) {
                throw new RuntimeException('Failed to remove addon asset link: '.$target);
            }
        } elseif (is_dir($target)) {
            if (!File::deleteDirectory($target)) {
                throw new RuntimeException('Failed to remove addon asset directory: '.$target);
            }
        }
    }

    /**
     * Remove the symlinks the old layout created under public/ext, and the
     * folder once empty, so an upgraded install does not serve two copies.
     * Only symlinks: anything else there was not made by the linker.
     */
    public function removeLegacyLinks(): void
    {
        $legacy = public_path('ext');

        if ($legacy === rtrim($this->assetsBase, '/') || is_link($legacy) || !is_dir($legacy)) {
            return;
        }

        foreach (new FilesystemIterator($legacy) as $entry) {
            if (is_link($entry->getPathname()) && !unlink($entry->getPathname())) {
                throw new RuntimeException('Failed to remove legacy addon asset link: '.$entry->getPathname());
            }
        }

        if (!new FilesystemIterator($legacy)->valid()) {
            rmdir($legacy);
        }
    }

    /**
     * Absolute path of the public symlink for an addon.
     */
    private function target(string $name): string
    {
        return $this->assetsBase.'/'.self::segment($name);
    }

    /**
     * Reduce an addon name to a single safe, lower-cased path segment, rejecting
     * any value that could escape the assets base (path traversal / separators).
     *
     * Shared with addon_vite() so the symlink target and the rendered asset URLs
     * always resolve to the same directory.
     */
    public static function segment(string $name): string
    {
        $normalized = str_replace('\\', '/', $name);
        $safe = basename($normalized);

        if (in_array($safe, ['', '.', '..'], true) || $safe !== $normalized) {
            throw new InvalidArgumentException('Invalid addon name for asset link target.');
        }

        return Str::lower($safe);
    }

    /**
     * The path from directory $from to $to, both absolute.
     */
    public static function relativePath(string $from, string $to): string
    {
        return Path::makeRelative($to, $from) ?: '.';
    }

    /**
     * Web path of the addon assets base relative to public/ (e.g. 'storage/ext'),
     * derived from the same config the symlinks are built against: a base
     * under public/ maps directly, one under a filesystems.links target
     * (storage/app/public) maps through that link.
     */
    public static function webBase(): string
    {
        $absolute = self::assetsPath();
        $roots = [public_path() => ''];

        foreach ((array) config('filesystems.links', []) as $link => $target) {
            if (str_starts_with((string) $link, public_path().'/')) {
                $roots[rtrim((string) $target, '/')] = trim(Str::after((string) $link, public_path()), '/');
            }
        }

        foreach ($roots as $root => $prefix) {
            if (str_starts_with($absolute, $root.'/')) {
                return trim($prefix.'/'.trim(substr($absolute, strlen($root)), '/'), '/');
            }
        }

        // A base the web server cannot reach has no URL of its own; keep the
        // default one rather than build it from an unrelated filesystem path.
        return 'storage/ext';
    }
}
