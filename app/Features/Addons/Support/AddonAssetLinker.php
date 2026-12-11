<?php

declare(strict_types=1);

namespace App\Features\Addons\Support;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;
use Symfony\Component\Filesystem\Path;

/**
 * Manages per-addon public asset symlinks: {addon}/public → public/ext/{lower-name}.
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
        return new self((string) config('addons.paths.assets', public_path('ext')));
    }

    /**
     * Symlink {addonPath}/public to {assetsBase}/{name}. Idempotent: replaces
     * an existing link, and removes it when the addon ships no public/.
     */
    public function link(string $name, string $addonPath): void
    {
        // First, so a version that dropped public/ does not leave the previous
        // version's link dangling.
        $this->unlink($name);

        $source = realpath($addonPath.'/public');

        if ($source === false || !is_dir($source)) {
            return;
        }

        File::ensureDirectoryExists($this->assetsBase);

        $target = $this->target($name);

        // Relative, so the link survives the install being moved or synced to another path.
        $base = realpath($this->assetsBase) ?: $this->assetsBase;

        if (!symlink(self::relativePath($base, $source), $target)) {
            throw new RuntimeException('Failed to create addon asset symlink: '.$target);
        }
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
     * Web path of the addon assets base relative to public/ (e.g. 'ext'),
     * derived from the same config the symlinks are built against.
     */
    public static function webBase(): string
    {
        $absolute = (string) config('addons.paths.assets', public_path('ext'));

        // A base outside public/ is not web-served there at all; keep the
        // default URL rather than build one from an unrelated filesystem path.
        if (!str_starts_with($absolute, public_path().'/')) {
            return 'ext';
        }

        $relative = trim(Str::after($absolute, public_path()), '/\\');

        return $relative !== '' ? $relative : 'ext';
    }
}
