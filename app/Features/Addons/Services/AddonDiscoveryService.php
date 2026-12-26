<?php

declare(strict_types=1);

namespace App\Features\Addons\Services;

use App\Features\Addons\Models\AddonBootCache;
use App\Features\Addons\Models\AddonManifest;
use App\Features\Addons\Support\AddonAssetLinker;
use App\Features\Addons\Support\AddonClassScanner;
use App\Features\Addons\Support\AddonQuarantine;
use App\Features\Addons\Support\AddonRoots;
use App\Features\Addons\Support\BootCache;
use App\Features\Addons\Support\ManifestParser;
use App\Features\Addons\Support\ManifestSchemaValidator;
use App\Features\Setup\Support\MigrationPaths;
use App\Models\Addon;
use App\Services\KvpService;
use App\Settings\GeneralSettings;
use App\Support\AdminNotice;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Reconciliation core: scans the configured addon location, upserts each
 * discovered addon into the addons table, and regenerates the enabled-only
 * boot cache.
 *
 * Design invariants (D-09 through D-15):
 *  - Idempotent: running multiple times produces the same DB state (D-14).
 *  - Enabled-flag preservation: operator disabled rows keep enabled=false (D-12).
 *  - Enabled-only cache: disabled addons are absent from the boot cache (D-13).
 *  - Malformed manifests: skipped with a warning; prime continues (D-15).
 *  - Cache-freshness gate: primeIfNeeded() runs when cache is absent or stale-schema (D2-09).
 *
 * Stateless and Octane-safe: no mutable instance properties.
 */
class AddonDiscoveryService
{
    public function __construct(
        private readonly ManifestParser $parser,
        private readonly BootCache $bootCache,
    ) {}

    /**
     * Reconcile addon state and (re)write the boot cache.
     *
     * Two modes, gated on isInstalled():
     *
     *  - v8 addon schema present: the DB is the source of truth. Optionally
     *    discover newly dropped-in addons (inserted disabled, D-12) when
     *    scan_for_new_on_boot is enabled, then reproject the enabled-only boot
     *    cache from the DB. This is the self-heal path — a deleted or
     *    stale-schema cache is rebuilt on the next boot.
     *
     *  - v8 addon schema absent (fresh install / v7 upgrade pre-migrate): the DB
     *    cannot be the source of truth, so the cache is bootstrapped directly from
     *    disk with every discovered addon enabled, allowing bundled modules to
     *    load before the installer runs.
     */
    public function run(): void
    {
        if ($this->isInstalled()) {
            if (config('addons.scan_for_new_on_boot')) {
                $this->discoverNewAddons();
            }

            $this->rebuildCache();

            return;
        }

        $manifests = $this->scanRoot();
        /** @var list<AddonBootCache> $rows */
        $rows = [];

        // No addons table to say what an admin enabled, so only the bundled ones load.
        foreach ($manifests as $m) {
            if ($m->isBundled()) {
                $rows[] = self::buildBootCacheRow($m);
            }
        }

        $this->bootCache->write($rows, null, $this->diskFingerprint());
    }

    /**
     * Whether the v8 addon-engine schema is present.
     *
     * Probes for the `registry_id` column — new in v8 — rather than mere table
     * existence. A v7 install has no addons table (and no registry_id), and run()
     * executes during web-request boot (AddonServiceProvider::boot), so an
     * unguarded query/upsert before `migrate` would fatal every request.
     * Returning false routes run() to the DB-free disk bootstrap, which self-heals
     * once migrated. A connection failure is swallowed and reported as not-installed.
     */
    private function isInstalled(): bool
    {
        try {
            return Schema::hasColumn('addons', 'registry_id');
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Run the prime only when the boot cache is absent or has a stale schema (D2-09).
     *
     * @return bool True when the prime was executed; false when cache was already fresh.
     */
    public function primeIfNeeded(): bool
    {
        // Rebuild when the cache is schema-stale OR when it no longer reflects the
        // current DB addons state. isFresh() alone only catches code-schema drift
        // (D2-09): an addon enabled/disabled/installed/deleted in the DB after the
        // cache was written leaves a schema-valid but data-stale cache that would
        // never rebuild — so its namespace is never registered and its seeder
        // fails class-not-found. The fingerprint check closes that gap.
        if ($this->bootCache->isFresh() && $this->cacheMatchesDatabase() && $this->cacheMatchesDisk()) {
            return false;
        }

        $this->run();

        return true;
    }

    /**
     * Whether the boot cache was built from the current DB `addons` state.
     *
     * Compares the fingerprint stamped into the cache against a freshly computed
     * one. A null DB fingerprint (table absent / DB unreachable / pre-install)
     * means there is nothing to reconcile against, so the cache is left as-is —
     * the fresh-install disk bootstrap owns it until migrations land.
     */
    private function cacheMatchesDatabase(): bool
    {
        $databaseFingerprint = $this->databaseFingerprint();

        if ($databaseFingerprint === null) {
            return true;
        }

        return $this->bootCache->fingerprint() === $databaseFingerprint;
    }

    /**
     * A cheap fingerprint of the DB `addons` table: row count + latest mutation
     * timestamp. Any enable/disable/install/delete/update changes the count or
     * bumps updated_at, so a changed fingerprint means the enabled-set diverged.
     *
     * Returns null when the table cannot be queried (not yet migrated), so the
     * pre-install boot path is never blocked by a failing query.
     */
    private function databaseFingerprint(): ?string
    {
        try {
            $row = Addon::query()->selectRaw('count(*) as c, max(updated_at) as m')->first();

            return (int) ($row->c ?? 0).':'.($row->m ?? '');
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Whether the boot cache was built from the current state of disk.
     *
     * Compares the disk fingerprint stamped into the cache against a freshly
     * computed one. A null stored fingerprint means the cache predates this
     * field, which the BootCache::SCHEMA bump already handles by forcing one
     * rebuild.
     */
    private function cacheMatchesDisk(): bool
    {
        return $this->bootCache->diskFingerprint() === $this->diskFingerprint();
    }

    /**
     * A fingerprint of the addon manifests on disk: for each immediate child
     * directory of the addons base path, the mtime+size of manifest.json and
     * composer.json (both feed a boot-cache entry — namespace and version
     * derive from composer.json). Hashing the sorted set means an added or
     * removed addon directory, or an edited manifest, changes the hash.
     *
     * databaseFingerprint() cannot see any of this: renaming an addon in its
     * manifest.json leaves the addons table untouched, so without a disk
     * dimension the cache serves the old manifest values forever.
     */
    private function diskFingerprint(): string
    {
        $parts = [];

        // File::directories() follows symlinks, so a dev link counts, and a
        // release that replaces a bundled copy changes the hash.
        foreach (array_keys(AddonRoots::scanned()) as $root) {
            foreach (is_dir($root) ? File::directories($root) : [] as $dir) {
                foreach ([...ManifestParser::MANIFEST_FILES, 'composer.json'] as $file) {
                    $path = $dir.'/'.$file;

                    if (!File::exists($path)) {
                        continue;
                    }

                    $parts[] = $path.'|'.filemtime($path).'|'.filesize($path);
                }
            }
        }

        sort($parts);

        return sha1(implode("\n", $parts));
    }

    /**
     * Discover new addons and update the boot cache.
     *
     * This method scans the predefined addon locations to discover new addons
     * on disk. Detected addons are cross-referenced with the database to determine
     * their enabled status.
     *
     * - Addons with a `registry_id`:
     *   - If found in the database, the enabled state is inherited.
     *   - If not found, the addon is considered new and disabled by default.
     *
     * - Addons without a `registry_id` (legacy):
     *   - If found in the database (searched by path), the enabled state is inherited.
     *   - If not found, the addon is treated as new and disabled by default.
     *
     * Newly discovered addons are upserted into the database where necessary.
     * They're *not* inserted into the boot cache until they're installed
     *
     * Important: This also writes the newly discovered addons into the database
     * but does not regenerate the boot cache. The boot cache is only regenerated
     * when the plug-in is installed.
     *
     * @return Collection<Addon>
     */
    public function discoverNewAddons(): Collection
    {
        $newAddons = collect();

        // An older install's table may miss columns upsert() writes; the update run scans again.
        if (app(MigrationPaths::class)->corePending()) {
            return $newAddons;
        }

        $manifests = $this->scanRoot();
        if ($manifests === []) {
            return $newAddons;
        }

        /** @var Collection<Addon> $installedAddons */
        $installedAddons = Addon::query()->get();

        /** @var AddonManifest $m */
        foreach ($manifests as $m) {
            // If the addon is already in the DB, don't do anything with it.
            // registry_id is the only identity: name and namespace both change
            // across versions, and matching on them let a renamed addon look
            // installed while its row still pointed at the old one.
            $installed = $installedAddons->first(fn (Addon $addon): bool => $addon->registry_id === $m->registryId
                || $this->isLegacyRowFor($addon, $m));

            if ($installed) {
                $this->healLegacyIdentity($installed, $m);

                // Syncs path/version/namespace only; `enabled` and
                // `installed_at` are kept.
                $this->upsert($m);

                continue;
            }

            $newAddons->push($this->upsert($m));
        }

        return $newAddons;
    }

    /**
     * Whether this row predates the registry_id requirement and belongs to
     * this manifest.
     *
     * Only reachable when the code is ahead of the schema — a deploy that
     * ships this file before `migrate` runs. Without it every such row looks
     * like a new addon, upsert() inserts a second row with the same namespace,
     * and the unique index on `namespace` throws inside AddonServiceProvider::
     * boot() where nothing catches it: every request 500s until migrations run.
     */
    private function isLegacyRowFor(Addon $addon, AddonManifest $m): bool
    {
        return blank($addon->registry_id) && $addon->namespace === $m->namespace;
    }

    /**
     * Stamp the manifest's registry_id onto a row that has none, so the match
     * above is needed exactly once per addon.
     */
    private function healLegacyIdentity(Addon $addon, AddonManifest $m): void
    {
        if (!blank($addon->registry_id)) {
            return;
        }

        $addon->registry_id = $m->registryId;
        $addon->save();
    }

    /**
     * Regenerate the boot cache from current DB enabled state.
     *
     * Scans manifests on disk, matches each to its DB row, and writes only the
     * enabled addons (enabled-only cache invariant, D-13). This is the cache
     * regeneration that lifecycle mutations (enable/disable/delete/install/update)
     * must call — run() does NOT rewrite the cache on an installed system.
     */
    public function rebuildCache(): void
    {
        $skipped = [];
        $manifests = $this->scanRoot($skipped);
        $this->reportPhpvms7Modules($skipped);

        /** @var Collection<int, Addon> $installed */
        $installed = Addon::where('enabled', true)->get();

        /** @var list<AddonBootCache> $cacheRows */
        $cacheRows = [];

        foreach ($manifests as $m) {
            $addon = $installed->first(fn (Addon $a): bool => $a->registry_id === $m->registryId
                || $this->isLegacyRowFor($a, $m));

            if ($addon !== null) {
                $cacheRows[] = self::buildBootCacheRow($m);
            }
        }

        // Stamp the DB and disk fingerprints so a later boot can tell this cache
        // still matches the current addons state (see primeIfNeeded/cacheMatchesDatabase/cacheMatchesDisk).
        // The active theme rides along so SetActiveTheme can skip the settings.
        $this->bootCache->write($cacheRows, $this->databaseFingerprint(), $this->diskFingerprint(), $this->storedTheme());
    }

    /**
     * The active theme as stored, for the boot cache.
     *
     * Read from a fresh settings instance, not the one this request holds:
     * that one may predate a theme saved by another request while an addon was
     * installing, and the rebuild would put the old theme back. Null when the
     * settings cannot be read, so SetActiveTheme keeps asking the settings
     * instead of serving a fallback theme from the cache.
     */
    private function storedTheme(): ?string
    {
        try {
            return new GeneralSettings()->theme;
        } catch (Throwable $throwable) {
            Log::warning('Could not read the active theme for the addon boot cache', ['exception' => $throwable->getMessage()]);

            return null;
        }
    }

    /**
     * Scan the addon root and modules/, one manifest per addon.
     *
     * De-duplication is on registry_id, which ManifestParser guarantees is
     * present and non-empty — a directory without one never produces a
     * manifest. The first copy found loads, in {@see AddonRoots::scanned()}
     * order. A copy in a later directory is skipped: it is the one a
     * registry update in the root replaced. Two copies in the same directory
     * (one left by hand) are logged, and the second is inert.
     *
     * @param  list<string>    $phpvms7 filled with the directory names of skipped 7.x modules
     * @return AddonManifest[]
     */
    private function scanRoot(array &$phpvms7 = []): array
    {
        /** @var array<string, AddonManifest> $chosen */
        $chosen = [];
        /** @var array<string, array{AddonManifest, list<string>}> $invalid */
        $invalid = [];

        foreach (AddonRoots::scanned() as $dir => $skip) {
            /** @var array<string, AddonManifest> $found */
            $found = [];

            foreach ($this->scanLocation($dir, $skip, $invalid, $phpvms7) as $manifest) {
                if (isset($chosen[$manifest->registryId])) {
                    continue;
                }

                if (isset($found[$manifest->registryId])) {
                    Log::warning(sprintf(
                        'AddonDiscoveryService: "%s" is in %s twice — loading %s, ignoring %s',
                        $manifest->name,
                        $dir,
                        $found[$manifest->registryId]->path,
                        $manifest->path,
                    ));

                    continue;
                }

                $found[$manifest->registryId] = $manifest;
            }

            $chosen = [...$chosen, ...$found];
        }

        // After de-duplication, so an invalid copy that a valid one replaces is not quarantined.
        foreach ($invalid as $registryId => [$manifest, $errors]) {
            if (!isset($chosen[$registryId])) {
                $this->quarantineInvalid($manifest, $errors);
            }
        }

        return array_values($chosen);
    }

    /**
     * Enumerate immediate subdirectories of $dir and parse each manifest.
     *
     * Returns an empty array when the directory does not exist; modules
     * may be absent on a fresh install (LOAD-01). Entries named in $skip are
     * passed over.
     *
     * Path-traversal guard (T-04-03): each entry must be a direct child of the
     * scanned base dir. Direct-child symlinks are permitted even when their
     * target lives outside the project (operator-placed = trusted; supports
     * symlinked local-module dev). Broken symlinks and non-direct-child entries
     * are skipped and logged.
     *
     * @param  list<string>                                      $skip
     * @param  array<string, array{AddonManifest, list<string>}> $invalid schema-invalid manifests, by registry_id
     * @param  list<string>                                      $phpvms7
     * @return AddonManifest[]
     */
    private function scanLocation(string $dir, array $skip, array &$invalid, array &$phpvms7): array
    {
        if (!is_dir($dir)) {
            return [];
        }

        $realBase = realpath($dir);

        if ($realBase === false) {
            return [];
        }

        $results = [];

        foreach (File::directories($dir) as $subDir) {
            if (in_array(basename((string) $subDir), $skip, true)) {
                continue;
            }

            $resolved = realpath($subDir);

            // Broken symlink or vanished directory — nothing to scan.
            if ($resolved === false) {
                Log::warning(sprintf("AddonRuntimeService: skipping '%s' — path does not resolve", $subDir));

                continue;
            }

            // T-04-03: the entry must be an immediate child of the scanned base.
            // A symlink placed directly under the base is allowed even when its
            // target lives outside the project: creating it requires filesystem
            // write access to the base — the same trust as dropping a real
            // module there — and addon providers execute arbitrary code anyway,
            // so this is not a security boundary. Allowing it supports the
            // standard symlinked local-module dev workflow. What stays blocked
            // is any entry that is not a direct child of the base.
            if (realpath(dirname($subDir)) !== $realBase) {
                Log::warning(sprintf("AddonRuntimeService: skipping '%s' — not a direct child of the addon base", $subDir));

                continue;
            }

            if ($this->isPhpvms7Module($resolved)) {
                Log::warning(sprintf("AddonRuntimeService: skipping '%s' — a phpvms 7 module, it needs an 8.x version", $resolved));
                $phpvms7[] = basename((string) $subDir);

                continue;
            }

            $manifest = $this->parser->parse($resolved);

            if (!$manifest instanceof AddonManifest) {
                Log::warning(sprintf("AddonRuntimeService: skipping '%s' — manifest.json is missing or invalid", $resolved));

                continue;
            }

            // Resolved per scan: the validator is scoped and this service is a singleton.
            $errors = app(ManifestSchemaValidator::class)->errors($manifest->raw);

            if ($errors !== []) {
                Log::warning(sprintf("AddonRuntimeService: skipping '%s' — manifest.json does not match the manifest schema: %s", $manifest->name, implode('; ', $errors)));
                $invalid[$manifest->registryId] ??= [$manifest, $errors];

                continue;
            }

            $results[] = $manifest;
        }

        return $results;
    }

    /**
     * A module.json without a registry ID, or a provider on the base class 8.x removed.
     * The provider is read, not loaded: loading it ends every request.
     */
    private function isPhpvms7Module(string $path): bool
    {
        $manifest = ManifestParser::manifestPath($path);
        $data = $manifest === null ? null : json_decode((string) file_get_contents($manifest), true);

        if (!is_array($data)) {
            return false;
        }

        if (str_ends_with($manifest, '/module.json') && blank($data['registry_id'] ?? null)) {
            return true;
        }

        foreach ((array) ($data['providers'] ?? []) as $provider) {
            $file = Str::afterLast((string) $provider, '\\').'.php';

            foreach (['/Providers/', '/app/Providers/'] as $dir) {
                if (is_file($path.$dir.$file)
                    && preg_match('/^\s*(use\s+|.*\bextends\s+\\\\)App\\\\Contracts\\\\Modules\\\\ServiceProvider\b/m', (string) file_get_contents($path.$dir.$file)) === 1) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Tell the admins once about each skipped 7.x module.
     *
     * @param list<string> $names
     */
    private function reportPhpvms7Modules(array $names): void
    {
        if ($names === [] || app(MigrationPaths::class)->corePending()) {
            return;
        }

        sort($names);

        try {
            $kvp = app(KvpService::class);

            if (array_diff($names, (array) $kvp->get('phpvms7_modules', [])) === []) {
                return;
            }

            if (AdminNotice::send(
                'phpvms 7 modules were skipped',
                'These modules need an 8.x version and are not loaded: '.implode(', ', $names).'. Their files and data are kept.',
            )) {
                $kvp->save('phpvms7_modules', $names);
            }
        } catch (Throwable $throwable) {
            Log::warning('Could not tell the admins about the skipped phpvms 7 modules: '.$throwable->getMessage());
        }
    }

    /**
     * Disable an enabled addon whose manifest.json fails the schema, and notify the admins.
     *
     * Only enabled rows: disabling rescans, and the rescan finds the row already off.
     *
     * @param list<string> $errors
     */
    private function quarantineInvalid(AddonManifest $manifest, array $errors): void
    {
        if (!$this->isInstalled() || !Addon::query()->where('namespace', $manifest->namespace)->where('enabled', true)->exists()) {
            return;
        }

        app(AddonQuarantine::class)->handle($manifest->namespace, $manifest->name, 'manifest.json', new RuntimeException(implode('; ', $errors)));
    }

    /**
     * Build a boot cache row from a manifest.
     */
    public static function buildBootCacheRow(AddonManifest $m): AddonBootCache
    {
        return new AddonBootCache(
            name: $m->name,
            alias: $m->alias,
            type: $m->type,
            registryId: $m->registryId,
            namespace: $m->namespace,
            providers: $m->providers,
            path: $m->path,
            autoloadPath: $m->autoloadPath,
            files: $m->files,
            discovered: self::discoverClasses($m),
            icon: $m->icon,
        );
    }

    /**
     * The classes in the addon's listener, hook and policy directories, saved
     * in the boot cache so a production boot does not read the directories.
     *
     * @return array{listeners: list<class-string>, hooks: list<class-string>, policies: list<class-string>}
     */
    private static function discoverClasses(AddonManifest $m): array
    {
        $namespace = rtrim($m->namespace, '\\');
        $scanner = new AddonClassScanner();
        $addon = $m->alias ?? $m->name;

        return [
            'listeners' => $scanner->scan($m->autoloadPath.'/Listeners', $namespace.'\\Listeners', addon: $addon),
            'hooks'     => $scanner->scan($m->autoloadPath.'/Hooks', $namespace.'\\Hooks', addon: $addon),
            'policies'  => $scanner->scan($m->autoloadPath.'/Policies', $namespace.'\\Policies', addon: $addon),
        ];
    }

    /**
     * Upsert one addon row into the DB, preserving the operator's enabled flag (D-12).
     *
     * Match key: registry_id, the addon's only stable identity.
     *
     * Resolves the existing row by its match key before writing, so re-priming
     * (or a retried/interrupted scan) updates in place instead of inserting a
     * duplicate. The enabled flag + installed_at are written only when the row
     * is genuinely new, so an operator-disabled row keeps enabled=false (D-12).
     */
    private function upsert(AddonManifest $m): Addon
    {
        $addon = Addon::firstOrNew(['registry_id' => $m->registryId]);

        $addon->name = $m->name;
        $addon->namespace = $m->namespace;
        $addon->type = $m->type;
        $addon->version = $m->version;
        $addon->registry_id = $m->registryId;
        $addon->path = $m->path;
        // Bundled is a property of the module (not an operator choice), so keep
        // it in sync on every discovery, including existing rows.
        $addon->bundled = $m->isBundled();

        if (!$addon->exists) {
            // Newly discovered addons install disabled — except bundled ones,
            // which ship enabled by default.
            $addon->enabled = $m->isBundled();
            $addon->installed_at = now();
        }

        $wasNew = !$addon->exists;

        $addon->save();

        if ($wasNew && $m->isBundled()) {
            $this->linkBundledAssets($m);
        }

        return $addon;
    }

    /**
     * Link the public assets of a bundled addon discovery has just enabled.
     *
     * Install and update link assets themselves, but a bundled addon never goes
     * through them: it is enabled here, by discovery, on a fresh install or when
     * a release first ships it. Without this its assets (a bundled theme's
     * `/storage/ext/<name>/build`) are unreachable until `addons:relink`.
     *
     * Never throws: discovery runs during boot, and a host that cannot create
     * symlinks must still serve the site. `addons:relink` repairs it later.
     */
    private function linkBundledAssets(AddonManifest $m): void
    {
        try {
            app(AddonAssetLinker::class)->link($m->name, $m->path);
        } catch (Throwable $throwable) {
            Log::warning(sprintf('AddonDiscoveryService: could not link assets for bundled addon "%s": %s', $m->name, $throwable->getMessage()));
        }
    }
}
