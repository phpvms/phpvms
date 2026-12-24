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
 * container start. A copy that is the same version as the release, or newer,
 * is kept. An older or unversioned one is replaced.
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

        if (is_link($entry)) {
            $target = realpath($entry);

            if ($target !== false && ($dev || $target !== realpath($source))) {
                return self::KEPT;
            }
        } elseif (is_dir($entry)) {
            $installed = $this->parser->parse($entry)?->version;
            $bundled = $this->parser->parse($source)?->version;

            if (AddonVersions::isNewer($installed, $bundled) || (!$dev && $installed !== null && $installed === $bundled)) {
                return self::KEPT;
            }
        } elseif (file_exists($entry)) {
            throw new RuntimeException(sprintf('%s is in the way of the bundled "%s" addon.', $entry, $name));
        }

        $result = is_link($entry) || is_dir($entry) ? self::REPLACED : ($dev ? self::LINKED : self::COPIED);
        $this->place($source, $entry, $dev);

        return $result;
    }

    /**
     * Stage the copy or link beside the entry, then swap, so a failure never
     * leaves a partial addon. Dot names are skipped by discovery.
     */
    private function place(string $source, string $entry, bool $link): void
    {
        File::ensureDirectoryExists(dirname($entry));
        $suffix = uniqid('', true);
        $staged = dirname($entry).'/.'.basename($entry).'.new-'.$suffix;
        $aside = dirname($entry).'/.'.basename($entry).'.old-'.$suffix;

        try {
            if (!$link) {
                // node_modules is a dev build dependency, and large.
                new Filesystem()->mirror($source, $staged, Finder::create()->in($source)->exclude('node_modules')->ignoreDotFiles(false)->ignoreVCS(false));
            } elseif (!@symlink(AddonAssetLinker::relativePath(dirname($staged), $source), $staged)) {
                throw new RuntimeException(sprintf('Could not create the symlink %s. phpvms requires symlink support.', $entry));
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
