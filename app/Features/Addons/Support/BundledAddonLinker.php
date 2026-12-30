<?php

declare(strict_types=1);

namespace App\Features\Addons\Support;

use Illuminate\Support\Facades\File;
use RuntimeException;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Finder\Finder;

/**
 * Copies each bundled addon from modules/<name> into the addon root, so a
 * registry update of one lands on the persistent storage volume.
 *
 * It runs after migrate, by the installer and updater, and on each Docker
 * container start. A newer copy, or one with the same files as
 * the release, is kept. Any other is replaced, the same version too.
 *
 * In local and demo the entry is a link to modules/<name> instead, so edits
 * there show at once; only a newer copy is kept.
 *
 * A link to somewhere other than modules/<name> is a dev checkout and is left
 * alone.
 */
final readonly class BundledAddonLinker
{
    public const string COPIED = 'copied';

    public const string REPLACED = 'replaced';

    public const string KEPT = 'kept';

    public const string LINKED = 'linked';

    public function __construct(private ManifestParser $parser) {}

    /**
     * What was done for each bundled addon whose files are present.
     *
     * @return array<string, self::COPIED|self::LINKED|self::REPLACED|self::KEPT>
     *
     * @throws RuntimeException when a copy cannot be made
     */
    public function link(): array
    {
        $root = AddonRoots::root();
        $results = [];

        foreach (AddonRoots::bundled() as $name) {
            $source = AddonRoots::bundledSource().'/'.$name;

            if (!is_dir($source)) {
                continue;
            }

            $results[$name] = $this->linkOne($root, $name, $source);
        }

        return $results;
    }

    /**
     * @return self::COPIED|self::LINKED|self::REPLACED|self::KEPT
     */
    private function linkOne(string $root, string $name, string $source): string
    {
        $entry = $root.'/'.$name;
        $dev = is_local_env();
        $this->restoreBackup($entry);
        $this->removeStale($entry);

        if ($this->keeps($entry, $source, $dev)) {
            return self::KEPT;
        }

        if (file_exists($entry) && !is_dir($entry)) {
            throw new RuntimeException(sprintf('%s is in the way of the bundled "%s" addon.', $entry, $name));
        }

        $result = is_link($entry) || is_dir($entry) ? self::REPLACED : ($dev ? self::LINKED : self::COPIED);

        return $this->place($source, $entry, $dev) ? $result : self::KEPT;
    }

    /**
     * Whether what is at $entry stays.
     */
    private function keeps(string $entry, string $source, bool $dev): bool
    {
        // A registry update has moved the old copy aside and may not have placed
        // the new one yet. An old backup is from a killed update.
        if (max([0, ...array_values($this->siblings($entry, 'bak'))]) >= time() - 3600) {
            return true;
        }

        if (is_link($entry)) {
            $target = realpath($entry);

            return $target !== false && ($dev || $target !== realpath($source));
        }

        if (!is_dir($entry)) {
            return false;
        }

        $installed = $this->parser->parse($entry)?->version;
        $bundled = $this->parser->parse($source)?->version;

        return AddonVersions::isNewer($installed, $bundled) || (!$dev && $this->hashes($entry) === $this->hashes($source));
    }

    /**
     * What a copy of an addon holds. node_modules is a dev build dependency, and large.
     */
    private function files(string $dir): Finder
    {
        return Finder::create()->in($dir)->exclude('node_modules')->ignoreDotFiles(false)->ignoreVCS(false);
    }

    /**
     * @return array<string, string> relative path => content hash
     */
    private function hashes(string $dir): array
    {
        $hashes = [];

        foreach ($this->files($dir)->files() as $file) {
            $hashes[$file->getRelativePathname()] = hash_file('xxh128', $file->getPathname());
        }

        ksort($hashes);

        return $hashes;
    }

    /**
     * Stage the copy or link beside the entry, then swap, so a failure never
     * leaves a partial addon. Dot names are skipped by discovery.
     *
     * @return bool false when a registry update landed while staging, and stays
     */
    private function place(string $source, string $entry, bool $link): bool
    {
        File::ensureDirectoryExists(dirname($entry));
        // The time lets removeStale() leave a running process's entries alone.
        $suffix = time().'-'.uniqid();
        $staged = dirname($entry).'/.'.basename($entry).'.new-'.$suffix;
        $aside = dirname($entry).'/.'.basename($entry).'.old-'.$suffix;

        try {
            if (!$link) {
                new Filesystem()->mirror($source, $staged, $this->files($source));

                // mirror() keeps the release's file times. Blade would keep a view it compiled after them.
                foreach ($this->files($staged)->files() as $file) {
                    touch($file->getPathname());
                }
            } elseif (!@symlink(AddonAssetLinker::relativePath(dirname($staged), $source), $staged)) {
                throw new RuntimeException(sprintf('Could not create the symlink %s. phpvms requires symlink support.', $entry));
            }

            if ($this->keeps($entry, $source, $link)) {
                return false;
            }

            $movedAside = (is_link($entry) || is_dir($entry)) && rename($entry, $aside);

            if (!rename($staged, $entry)) {
                if ($movedAside) {
                    rename($aside, $entry);
                }

                throw new RuntimeException(sprintf('Could not place the bundled addon at %s.', $entry));
            }
        } finally {
            $this->remove($staged);
        }

        $this->remove($aside);

        return true;
    }

    /**
     * A registry update killed before it placed the new version leaves the old
     * one only in its backup. Put the newest back.
     */
    private function restoreBackup(string $entry): void
    {
        if (file_exists($entry) || is_link($entry)) {
            return;
        }

        $backups = array_filter($this->siblings($entry, 'bak'), fn (int $made): bool => $made < time() - 3600);
        arsort($backups);

        // @: another container may restore it first.
        if ($backups !== []) {
            @rename(array_key_first($backups), $entry);
        }
    }

    /**
     * Delete what a killed run left beside $entry. A backup goes only once the
     * entry is there, so the only copy is never removed.
     */
    private function removeStale(string $entry): void
    {
        $stale = [...$this->siblings($entry, 'new'), ...$this->siblings($entry, 'old')];

        if (file_exists($entry)) {
            $stale += $this->siblings($entry, 'bak');
        }

        foreach ($stale as $path => $made) {
            if ($made < time() - 3600) {
                $this->remove($path);
            }
        }
    }

    /**
     * The `.<name>.<kind>-<time>-<id>` entries beside $entry.
     *
     * @return array<string, int> path => when it was made
     */
    private function siblings(string $entry, string $kind): array
    {
        $prefix = dirname($entry).'/.'.basename($entry).'.'.$kind.'-';
        $siblings = [];

        foreach (glob($prefix.'*') ?: [] as $path) {
            $siblings[$path] = (int) substr($path, strlen($prefix));
        }

        return $siblings;
    }

    private function remove(string $path): void
    {
        // Never deleteDirectory() a link: it empties modules/<name>.
        if (is_link($path)) {
            unlink($path);
        } else {
            File::deleteDirectory($path);
        }
    }
}
