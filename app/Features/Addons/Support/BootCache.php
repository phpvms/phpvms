<?php

declare(strict_types=1);

namespace App\Features\Addons\Support;

use App\Features\Addons\Models\AddonBootCache;
use App\Features\Addons\Models\AddonManifest;
use App\Features\Addons\Services\AddonDiscoveryService;
use Illuminate\Support\Collection;
use RuntimeException;

/**
 * Low-level read/write API over the exported boot manifest
 * config addons.paths.boot_cache (STATE-02, D-10, D-14).
 *
 * Merges the former BootCache (atomic file I/O) and AddonRegistry (cache-backed
 * read helpers) into a single surface. Operates exclusively on the boot cache
 * file — performs NO database reads.
 *
 * Stateless and Octane-safe: reads from disk on every call. Another Octane
 * worker may have rewritten the cache between requests; never cache contents
 * on the instance.
 */
class BootCache
{
    /** @var list<AddonBootCache>|null */
    private ?array $bundled = null;

    /**
     * Cache schema version. Increment when the on-disk shape changes
     * so stale-schema files are treated as absent (D2-09).
     */
    public const int SCHEMA = 9;

    /**
     * Return enabled addons from the boot cache (DB-free hot path, D-10).
     * The cache holds enabled addons only.
     *
     * Returns an empty collection when the cache is absent.
     *
     * @return Collection<int, AddonBootCache>
     */
    public function enabled(): Collection
    {
        return $this->entries();
    }

    /**
     * Return every addon entry from the boot cache (enabled and disabled).
     *
     * @return Collection<int, AddonBootCache>
     */
    public function all(): Collection
    {
        return $this->entries();
    }

    /**
     * The bundled addons, read from disk so a worker with no
     * or a stale cache still loads them, then the cached ones. A cached entry
     * with the same registry ID wins: it is a registry update an admin installed.
     *
     * @return Collection<int, AddonBootCache>
     */
    private function entries(): Collection
    {
        $cached = collect($this->read());

        $ids = $cached->pluck('registryId')->all();

        return collect($this->bundled())
            ->reject(fn (AddonBootCache $entry): bool => in_array($entry->registryId, $ids, true))
            ->concat($cached)
            ->values();
    }

    /**
     * The release copy, or the copy in the root when a registry update made it
     * newer. A tie loads the release copy while the linker keeps the root one, so
     * a release must bump the version of a bundled addon it changes. A later
     * update writes the cache, which wins, so these are kept for
     * the life of the instance.
     *
     * @return list<AddonBootCache>
     */
    private function bundled(): array
    {
        if ($this->bundled !== null) {
            return $this->bundled;
        }

        $parser = new ManifestParser();
        $this->bundled = [];

        foreach (AddonRoots::bundled() as $name) {
            $manifest = $parser->parse(AddonRoots::bundledSource().'/'.$name);
            $copy = $parser->parse(AddonRoots::root().'/'.$name);

            if (AddonVersions::isNewer($copy?->version, $manifest?->version)) {
                $manifest = $copy;
            }

            if ($manifest instanceof AddonManifest) {
                $this->bundled[] = AddonDiscoveryService::buildBootCacheRow($manifest);
            }
        }

        return $this->bundled;
    }

    /**
     * Absolute path to the boot cache file.
     *
     * Config-driven so tests can redirect writes to a temp path instead of
     * clobbering the site's own list.
     */
    public function path(): string
    {
        return (string) config('addons.paths.boot_cache', storage_path('framework/phpvms-addons.json'));
    }

    /**
     * Return true if the boot cache file exists (raw file_exists check).
     */
    public function exists(): bool
    {
        return file_exists($this->path());
    }

    /**
     * Return true when the file exists AND its schema matches the current SCHEMA.
     *
     * A stale-schema cache (including Phase-1 bare-list files) returns false (D2-09).
     */
    public function isFresh(): bool
    {
        $data = $this->loadEnvelope();

        return $data !== null && ($data['schema'] ?? null) === self::SCHEMA;
    }

    /**
     * The DB `addons`-table fingerprint this cache was built from, or null when
     * absent (fresh-install disk bootstrap) or the file is missing/stale-schema.
     *
     * AddonDiscoveryService compares this against a freshly computed fingerprint
     * to decide whether the cache still reflects the current DB enabled-set.
     */
    public function fingerprint(): ?string
    {
        $data = $this->loadEnvelope();

        if ($data === null || ($data['schema'] ?? null) !== self::SCHEMA) {
            return null;
        }

        $fingerprint = $data['fingerprint'] ?? null;

        return is_string($fingerprint) ? $fingerprint : null;
    }

    /**
     * The disk fingerprint this cache was built from, or null when absent
     * (fresh-install disk bootstrap), the file is missing/stale-schema, or the
     * cache predates this field — the SCHEMA bump to 4 forces one rebuild for
     * that last case, so a null here is only ever transient.
     *
     * AddonDiscoveryService compares this against a freshly computed disk
     * fingerprint to decide whether the cache still reflects the manifests on
     * disk — editing a manifest.json used to leave this cache serving stale values forever.
     */
    public function diskFingerprint(): ?string
    {
        $data = $this->loadEnvelope();

        if ($data === null || ($data['schema'] ?? null) !== self::SCHEMA) {
            return null;
        }

        $diskFingerprint = $data['disk_fingerprint'] ?? null;

        return is_string($diskFingerprint) ? $diskFingerprint : null;
    }

    /**
     * The site's active theme (`general.theme`) as of the last write, or null
     * when the file is missing, has a stale schema, or holds no theme.
     *
     * Lets SetActiveTheme pick the theme without reading the settings on every
     * request; it falls back to the setting when this is null.
     */
    public function theme(): ?string
    {
        $data = $this->loadEnvelope();

        if ($data === null || ($data['schema'] ?? null) !== self::SCHEMA) {
            return null;
        }

        $theme = $data['theme'] ?? null;

        return is_string($theme) && $theme !== '' ? $theme : null;
    }

    /**
     * Read the boot cache and return hydrated AddonBootCache rows.
     *
     * Returns an empty array when:
     *  - the file is absent (D-10 absence-only trust), or
     *  - the file's schema !== self::SCHEMA (stale/old-shape cache, D2-09).
     *
     * @return list<AddonBootCache>
     */
    public function read(): array
    {
        $data = $this->loadEnvelope();

        if ($data === null) {
            return [];
        }

        // Phase-1 bare-list file has no 'schema' key — treat as stale.
        if (($data['schema'] ?? null) !== self::SCHEMA) {
            return [];
        }

        $addons = $data['addons'] ?? [];

        if (!is_array($addons)) {
            return [];
        }

        return array_values(
            array_map(
                AddonBootCache::fromArray(...),
                $addons,
            )
        );
    }

    /**
     * Atomically write addon entries to the boot cache (D-14).
     *
     * Wraps rows in a versioned envelope with schema and generated_at fields.
     *
     * JSON and not PHP: another container or the CLI writes this file, and a web
     * process with opcache.validate_timestamps=0 would keep the old PHP.
     *
     * Uses a per-process temp file in the same directory so rename() is
     * POSIX-atomic and never crosses filesystems (T-03-02, T-03-03).
     *
     * The optional $fingerprint records the state of the DB `addons` table this
     * cache was built from, so a later boot can detect that the DB enabled-set
     * has diverged and rebuild (see AddonDiscoveryService). The optional
     * $diskFingerprint does the same for the manifests on disk.
     * BootCache itself performs no DB or disk reads — the caller computes and
     * passes both values, and the active $theme alike.
     *
     * @param list<AddonBootCache> $addons
     */
    public function write(array $addons, ?string $fingerprint = null, ?string $diskFingerprint = null, ?string $theme = null): void
    {
        $this->writeEnvelope([
            'schema'           => self::SCHEMA,
            'generated_at'     => gmdate('c'),
            'fingerprint'      => $fingerprint,
            'disk_fingerprint' => $diskFingerprint,
            'theme'            => $theme,
            'addons'           => array_map(fn (AddonBootCache $e): array => $e->toArray(), $addons),
        ]);
    }

    /**
     * Replace the active theme in the boot cache, keeping everything else.
     *
     * Does nothing when the file is missing or has a stale schema: the next
     * rebuild writes the whole cache, the theme included.
     */
    public function writeTheme(?string $theme): void
    {
        $data = $this->loadEnvelope();

        if ($data === null || ($data['schema'] ?? null) !== self::SCHEMA) {
            return;
        }

        $data['generated_at'] = gmdate('c');
        $data['theme'] = $theme;

        $this->writeEnvelope($data);
    }

    /**
     * Delete the boot cache file if it exists.
     */
    public function delete(): void
    {
        if ($this->exists()) {
            unlink($this->path());
        }
    }

    /**
     * @param array<string, mixed> $wrapper
     */
    private function writeEnvelope(array $wrapper): void
    {
        $content = json_encode($wrapper, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);

        $tmp = $this->path().'.tmp.'.getmypid().'.'.uniqid();

        file_put_contents($tmp, $content, LOCK_EX);

        if (!rename($tmp, $this->path())) {
            @unlink($tmp);
            throw new RuntimeException('BootCache: failed to atomically rename cache file.');
        }

        // Up to 8.0 the list lived here. Removed so nothing reads an old copy again.
        $legacy = base_path('bootstrap/cache/addons.php');

        if ($this->path() !== $legacy && is_file($legacy)) {
            @unlink($legacy);
        }
    }

    /**
     * Load and return the top-level envelope array from the cache file.
     *
     * Returns null when the file is absent or its content is not an array.
     *
     * @return array<string, mixed>|null
     */
    private function loadEnvelope(): ?array
    {
        if (!$this->exists()) {
            return null;
        }

        $data = json_decode((string) @file_get_contents($this->path()), true);

        return is_array($data) ? $data : null;
    }
}
