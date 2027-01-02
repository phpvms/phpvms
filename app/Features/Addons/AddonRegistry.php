<?php

declare(strict_types=1);

namespace App\Features\Addons;

use App\Contracts\Addons\AddonServiceProvider;
use App\Events\AddonInstalled;
use App\Events\AddonUpdated;
use App\Exceptions\AddonInstallException;
use App\Exceptions\AddonNotFoundException;
use App\Exceptions\AddonTablesPartlyDroppedException;
use App\Features\Addons\Actions\DropAddonTables;
use App\Features\Addons\Actions\PurgeAddonMigrationRecords;
use App\Features\Addons\Actions\RollbackAddonMigrations;
use App\Features\Addons\Actions\RunAddonSetup;
use App\Features\Addons\Actions\RunInFreshProcess;
use App\Features\Addons\Models\AddonManifest;
use App\Features\Addons\Services\AddonDiscoveryService;
use App\Features\Addons\Sources\AddonSource;
use App\Features\Addons\Support\AddonAssetLinker;
use App\Features\Addons\Support\AddonRoots;
use App\Features\Addons\Support\AddonSeedMarkers;
use App\Features\Addons\Support\AddonValidator;
use App\Features\Addons\Support\AddonVersions;
use App\Features\Addons\Support\CoreTables;
use App\Features\Addons\Support\ManifestParser;
use App\Features\Addons\Support\OctaneReloader;
use App\Features\Addons\Support\ThemeAddonRegistrar;
use App\Features\Addons\Support\TimeLimit;
use App\Models\Addon;
use App\Services\AddonSettingService;
use Closure;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

/**
 * Lifecycle façade for addons. Owns reads (find/all/enabled), enable/disable,
 * delete, install, update, asset linking, and Octane refresh.
 *
 * Reads return Addon Eloquent models. "enabled" is DB intent; "loaded" is the
 * boot-cache reality (what actually got PSR-4/provider-registered this worker).
 */
class AddonRegistry
{
    private ?Closure $undoUpdate = null;

    public function __construct(
        private readonly AddonAssetLinker $assetLinker,
        private readonly OctaneReloader $octane,
        private readonly AddonValidator $validator,
    ) {}

    /**
     * Find an addon by display name; null when not found.
     */
    public function find(string $name): ?Addon
    {
        return $this->all()->first(fn (Addon $addon): bool => $addon->getName() === $name);
    }

    /**
     * Find an addon by display name or throw.
     *
     * @throws AddonNotFoundException
     */
    public function findOrFail(string $name): Addon
    {
        return $this->find($name) ?? throw new AddonNotFoundException($name);
    }

    /**
     * Every addon row (enabled and disabled).
     *
     * @return Collection<int, Addon>
     */
    public function all(): Collection
    {
        return Addon::query()->get();
    }

    /**
     * Enabled addons (DB intent).
     *
     * @return Collection<int, Addon>
     */
    public function enabled(): Collection
    {
        return Addon::query()->where('enabled', true)->get();
    }

    /**
     * Disable an enabled addon whose directory is gone, so the warning is
     * logged once rather than on every request that scans enabled addons.
     *
     * A bundled addon or the active theme cannot be disabled; that refusal is
     * logged and swallowed so the caller's scan carries on.
     */
    public function disableMissing(Addon $addon): void
    {
        Log::warning(sprintf(
            'Addon "%s" is enabled but its path does not exist on disk; disabling it: %s',
            $addon->getName(),
            $addon->getPath(),
        ));

        try {
            $this->disable($addon->getName());
        } catch (RuntimeException $runtimeException) {
            Log::warning(sprintf('Addon "%s" could not be disabled: %s', $addon->getName(), $runtimeException->getMessage()));
        }
    }

    /**
     * Enable an addon: run its migrations and seeders, then flip the DB flag
     * and regenerate the boot cache. No-op when the addon is unknown.
     */
    public function enable(string $name): void
    {
        $addon = $this->find($name);

        if (!$addon instanceof Addon) {
            return;
        }

        // Before the flag flips: a failed migration leaves the addon disabled.
        app(RunAddonSetup::class)->handle($addon);

        $this->setEnabled($name, true);
    }

    /**
     * Disable an addon: flip the DB flag and regenerate the boot cache.
     * No-op when the addon is unknown.
     */
    public function disable(string $name): void
    {
        $this->setEnabled($name, false);
    }

    /**
     * Uninstall an addon, and report whether it was actually removed.
     *
     * What this does depends on which root the addon lives in. In the writable
     * installed root it is a real uninstall: row, asset links and files all go,
     * and it returns true. In the image root nothing can be removed — the files
     * belong to the image layer — so it is disabled instead, keeps its row, and
     * returns false. Callers must use the return value to describe the outcome;
     * telling an operator an addon was deleted when it was only switched off is
     * the misreport this return exists to prevent. Unknown addon: false.
     *
     * When $removeTables is true, the tables the addon owns are dropped (its
     * declared models' tables and the manifest `database.tables`, never a core
     * table), or its migrations are rolled back when it declares none. Its seed
     * markers are cleared and its saved settings are deleted, so a later
     * reinstall starts clean and re-seeds. What the addon owns is read before its
     * files are staged and deleted.
     *
     * When it is false the settings rows are deliberately left behind: they are
     * keyed on registry_id, not the addon row id, so reinstalling the addon
     * finds the operator's values again instead of resetting them to defaults.
     *
     * @return AddonDeleteOutcome which of the three things happened, so the
     *                            caller can report it without guessing
     */
    public function delete(string $name, bool $removeTables = false): AddonDeleteOutcome
    {
        $addon = $this->find($name);

        if (!$addon instanceof Addon) {
            return AddonDeleteOutcome::NotFound;
        }

        // The path too, so a row that lost its flag is still refused.
        if ($addon->isBundled() || AddonRoots::isBundledPath($addon->getPath())) {
            throw new RuntimeException(__('addons.errors.bundled_delete', ['name' => $name]));
        }

        $this->assertNotActiveTheme($addon, 'delete');

        // A linked addon (a dev checkout linked in by hand) cannot be removed
        // from disk here: its files are not in the addon root. Deleting
        // the row alone would be worse than useless — discoverNewAddons()
        // re-adds any manifest without one, so the addon would silently come
        // back. Disable it instead and keep the row, so it stays listed and
        // stays switchable.
        if (AddonRoots::isLinked($addon->getPath())) {
            // $removeTables is deliberately ignored here. The files stay, so the
            // addon can be re-enabled at any time; dropping its tables would
            // leave it re-enableable with no schema. The false return is how the
            // caller knows to say "disabled" rather than "removed" — reporting a
            // removal that did not happen is worse than refusing it.
            $this->setEnabled($name, false);

            return AddonDeleteOutcome::Disabled;
        }

        // Snapshot what the addon owns while its files are still in place and
        // its provider can still be loaded: afterwards the manifest and the
        // migrations are gone, and "Also remove its data" would drop nothing.
        $manifest = app(ManifestParser::class)->parse($addon->getPath());
        $tables = $removeTables ? $this->ownedTables($manifest) : [];

        $this->callLifecycle($manifest, 'onUninstall', $removeTables);

        // Stage the files: one atomic rename takes the addon out of discovery
        // while its migration files stay on disk for a rollback. A failure
        // before the first table is dropped renames them back, so the addon is
        // never left half removed. Once a table is gone it cannot be put back:
        // removeAddonTables() then logs what it could not remove instead of
        // throwing, and the removal finishes.
        $original = rtrim(realpath($addon->getPath()) ?: $addon->getPath(), '/');
        $staged = $this->stageAddonFiles($addon);
        $dataRemoved = false;

        try {
            if ($removeTables) {
                $this->removeAddonTables($addon, $tables, $staged ?? $addon->getPath());
                $dataRemoved = true;
            }

            if ($staged !== null) {
                $this->deleteStagedFiles($addon, $staged);
            }
        } catch (Throwable $throwable) {
            if (!$dataRemoved) {
                if ($staged !== null && File::isDirectory($staged)) {
                    rename($staged, $original);
                }

                throw $throwable;
            }

            Log::error(sprintf('AddonRegistry: the files of the "%s" addon could not be removed after its data was dropped; they remain at %s.', $addon->getName(), (string) $staged), [
                'exception' => $throwable,
            ]);
        }

        if ($removeTables) {
            app(AddonSeedMarkers::class)->clear($addon);
            app(AddonSettingService::class)->deleteFor($addon->registry_id);
        }

        $this->assetLinker->unlink($addon->getName());

        $addon->delete();

        app(AddonDiscoveryService::class)->rebuildCache();
        $this->bustPanelComponentCache();
        $this->refreshRuntime();

        return AddonDeleteOutcome::Removed;
    }

    /**
     * Rename the addon's directory to a hidden staging name inside its own
     * the addon root, so the rename is atomic and on one filesystem. Discovery
     * ignores dot-directories, so a staged addon is not found again.
     *
     * Containment guard: only a directory inside the addon root is touched,
     * because `addons.path` is a stored string a hand-edited row could aim
     * anywhere.
     *
     * @return string|null the staged path, or null when there is nothing to stage
     */
    private function stageAddonFiles(Addon $addon): ?string
    {
        $path = rtrim($addon->getPath(), '/');
        $path = realpath($path) ?: $path;

        if (!AddonRoots::contains($path)) {
            Log::warning(sprintf(
                'AddonRegistry: not removing files for "%s" — path %s is outside the addon root %s',
                $addon->getName(),
                $path === '' ? '(empty)' : $path,
                AddonRoots::root(),
            ));

            return null;
        }

        if (!File::isDirectory($path)) {
            return null;
        }

        $staged = dirname($path).'/.'.basename($path).'.removing-'.uniqid('', true);

        if (!rename($path, $staged)) {
            throw new RuntimeException(sprintf('Failed to stage the files for the "%s" addon at %s. Nothing was changed; the addon is still installed.', $addon->getName(), $path));
        }

        return $staged;
    }

    /**
     * Delete a staged addon directory, or throw. Verified by re-checking the
     * directory: `Filesystem::deleteDirectory()` returns true even when files
     * survive.
     *
     * @throws RuntimeException when the directory is still present afterwards
     */
    private function deleteStagedFiles(Addon $addon, string $staged): void
    {
        File::deleteDirectory($staged);

        clearstatcache(true, $staged);

        if (file_exists($staged)) {
            throw new RuntimeException(sprintf(
                'Failed to remove the files for the "%s" addon at %s. The addon is still installed.',
                $addon->getName(),
                $addon->getPath(),
            ));
        }
    }

    /**
     * Remove an addon's database tables on uninstall.
     *
     * Prefers the tables the addon owns, as snapshotted by {@see ownedTables()}:
     * those tables are dropped explicitly and the addon's migration records are
     * purged, so removal does not depend on the migrations having correct down()
     * methods. A table that core owns is skipped with a warning, whatever the
     * addon declares. When the addon owns no tables, falls back to rolling back
     * its migrations (running their down() methods).
     *
     * Throws only while every owned table is still there. Once one is dropped, a
     * failure is logged with what is left behind, so the caller does not restore
     * the addon over partly dropped data. The migration records are purged even
     * then: kept, they would make a reinstall skip creating the dropped tables.
     * A log that cannot be written is ignored for the same reason.
     *
     * @param list<string> $tables    the addon's owned tables, read before its files moved
     * @param string       $addonPath where the addon's files are now
     */
    private function removeAddonTables(Addon $addon, array $tables, string $addonPath): void
    {
        if ($tables !== []) {
            $core = CoreTables::all();
            $droppable = [];

            foreach ($tables as $table) {
                if (in_array($table, $core, true)) {
                    Log::warning(sprintf('AddonRegistry: not dropping table "%s" for addon "%s": it is a core table.', $table, $addon->getName()));

                    continue;
                }

                $droppable[] = $table;
            }

            try {
                $dropped = app(DropAddonTables::class)->handle($droppable);
            } catch (AddonTablesPartlyDroppedException $exception) {
                $dropped = $exception->dropped;

                rescue(fn () => Log::error(sprintf('AddonRegistry: the data of the "%s" addon was only partly removed; drop the remaining tables by hand.', $addon->getName()), [
                    'dropped'     => $exception->dropped,
                    'not_dropped' => $exception->notDropped,
                    'exception'   => $exception,
                ]), report: false);
            }

            $purge = app(PurgeAddonMigrationRecords::class);

            try {
                $purge->handle($addon, $addonPath);
            } catch (Throwable $throwable) {
                if ($dropped === []) {
                    throw $throwable;
                }

                rescue(fn () => Log::error(sprintf('AddonRegistry: the migration records of the "%s" addon could not be purged after its tables were dropped; a reinstall will not recreate them until the records are deleted.', $addon->getName()), [
                    'dropped'    => $dropped,
                    'migrations' => $purge->migrationNames($addon, $addonPath),
                    'exception'  => $throwable,
                ]), report: false);
            }

            return;
        }

        app(RollbackAddonMigrations::class)->handle($addon, $addonPath);
    }

    /**
     * The tables an addon owns: those of the models carrying `#[AddonModel]`
     * in its own tree, then the tables listed in its manifest `database.tables`.
     *
     * A provider whose scan fails contributes no tables.
     *
     * @return list<string>
     */
    private function ownedTables(?AddonManifest $manifest): array
    {
        if (!$manifest instanceof AddonManifest) {
            return [];
        }

        $tables = [];

        foreach ($this->addonProviders($manifest) as $provider) {
            try {
                foreach ($provider->ownedModels() as $model) {
                    $tables[] = new $model()->getTable();
                }
            } catch (Throwable $throwable) {
                Log::warning(sprintf('AddonRegistry: not dropping the model tables of "%s": %s', $manifest->name, $throwable->getMessage()));
            }
        }

        return array_values(array_unique([...$tables, ...$manifest->tables]));
    }

    /**
     * The addon's providers that are on the addon base, as instances: the one
     * Laravel already registered, else a fresh one (as the settings sync does).
     * Its classes are made loadable first, since an addon that is disabled or
     * just installed is not in the autoloader yet.
     *
     * @return list<AddonServiceProvider>
     */
    private function addonProviders(AddonManifest $manifest): array
    {
        $providers = [];

        try {
            app(AddonAutoLoader::class)->registerClasses($manifest);
        } catch (Throwable $throwable) {
            Log::warning(sprintf('AddonRegistry: could not load the classes of "%s": %s', $manifest->name, $throwable->getMessage()));

            return [];
        }

        foreach ($manifest->providers as $class) {
            try {
                if (!class_exists($class)) {
                    Log::warning(sprintf('AddonRegistry: the provider %s of "%s" could not be loaded from %s.', $class, $manifest->name, $manifest->autoloadPath));

                    continue;
                }

                if (!is_a($class, AddonServiceProvider::class, true)) {
                    continue;
                }

                $provider = app()->getProvider($class) ?? new $class(app());

                if ($provider instanceof AddonServiceProvider) {
                    $providers[] = $provider;
                }
            } catch (Throwable $throwable) {
                Log::warning(sprintf('AddonRegistry: could not load the provider %s of "%s": %s', $class, $manifest->name, $throwable->getMessage()));
            }
        }

        return $providers;
    }

    /**
     * Call a lifecycle method (`onInstall`, `onUpdate`, `onUninstall`) on each of
     * the addon's providers. A throw is logged and does not stop the operation.
     *
     * The manifest must be the one parsed where the addon's files are now: its
     * autoload path is what makes the providers loadable.
     */
    private function callLifecycle(?AddonManifest $manifest, string $method, mixed ...$arguments): void
    {
        if (!$manifest instanceof AddonManifest) {
            Log::warning(sprintf('AddonRegistry: %s() was not called: the addon manifest could not be read.', $method));

            return;
        }

        foreach ($this->addonProviders($manifest) as $provider) {
            try {
                $provider->{$method}(...$arguments);
            } catch (Throwable $throwable) {
                Log::error(sprintf('AddonRegistry: %s() of the "%s" addon failed: %s', $method, $manifest->name, $throwable->getMessage()), [
                    'exception' => $throwable,
                ]);
            }
        }
    }

    /**
     * Call the addon's onUpdate(). Run it in a process that started after the
     * new files were placed.
     */
    public function runUpdateHook(Addon $addon, string $from): void
    {
        $this->callLifecycle(app(ManifestParser::class)->parse($addon->getPath()), 'onUpdate', $from, (string) $addon->version);
    }

    /**
     * Rebuild public asset symlinks for every enabled addon.
     *
     * @param (Closure(string): mixed)|null $onMoved {@see AddonAssetLinker::link()}
     */
    public function relinkAssets(?Closure $onMoved = null): void
    {
        $this->assetLinker->removeLegacyLinks();

        foreach ($this->enabled() as $addon) {
            $this->linkAssets($addon, $onMoved);
        }
    }

    /**
     * Install an addon from a source (zip/url): fetch → validate → place →
     * register → link assets → reload workers. Does NOT run migrations.
     *
     * @param string|null $registryId the addon the source must hold, when the caller asked for one
     *
     * @throws AddonInstallException
     */
    public function install(AddonSource $source, ?string $registryId = null): Addon
    {
        $staging = $this->freshStagingPath();
        $extracted = $this->fetchIntoStaging($source, $staging);

        try {
            $manifest = $this->validator->validate($extracted);
            $this->assertSameAddon($manifest, $registryId);
            $this->assertThemeNameAvailable($manifest, $extracted);
            $safeName = $this->safeName($manifest);
            $root = AddonRoots::root();
            $dest = $root.'/'.$safeName;

            // Identity, not directory name. A second copy in the root would be
            // ignored by discovery, leaving files nothing ever loads — but the
            // bundled copies are named after their modules/ directory, so
            // comparing $safeName against them would miss the duplicate.
            // registry_id is the identity discovery itself de-duplicates on.
            if (Addon::query()->where('registry_id', $manifest->registryId)->exists()) {
                throw new AddonInstallException(__('addons.errors.already_installed', ['name' => $manifest->name]));
            }

            // Belt and braces for a directory with no row behind it, e.g. a
            // previous install that failed after placing files.
            if (File::exists($dest)) {
                throw new AddonInstallException(__('addons.errors.already_installed', ['name' => $manifest->name]));
            }

            File::ensureDirectoryExists($root);

            if (!$this->placeDirectory($extracted, $dest)) {
                throw new AddonInstallException(sprintf('Failed to place addon: %s', $manifest->name));
            }
        } finally {
            File::deleteDirectory($staging);
        }

        $addon = $this->register($manifest, $dest);

        $this->linkAssets($addon);
        $this->bustPanelComponentCache();
        $this->refreshRuntime();

        AddonInstalled::dispatch($addon);

        // Parsed again at $dest: the staging copy the validator read is gone,
        // and its autoload path with it.
        $this->callLifecycle(app(ManifestParser::class)->parse($dest), 'onInstall');

        return $addon;
    }

    /**
     * Update an installed addon's files from a new source, preserving its enabled
     * flag. Does NOT run migrations itself, but accepts an optional post-placement
     * hook (e.g. running the new version's migrations) that runs inside the
     * protected window: if it throws, the previous version is restored.
     *
     * Non-destructive: the current version's directory is moved aside (not
     * deleted) before the new version is placed. On ANY failure — placement or
     * the post-placement hook — the previous directory and database row are
     * restored and no tables are dropped, so a failed update never uninstalls a
     * working addon.
     *
     * The source must hold the same addon, at the installed version or a newer
     * one; to go back, uninstall first. Bundled addons rely on this too.
     *
     * @param Closure(Addon):void|null $afterPlace runs after the row is saved
     *                                             and the boot cache rebuilt
     *
     * @throws AddonInstallException
     */
    public function update(string $name, AddonSource $source, ?Closure $afterPlace = null): Addon
    {
        $existing = $this->find($name);

        if (!$existing instanceof Addon) {
            throw new AddonInstallException(__('addons.errors.not_installed', ['name' => $name]));
        }

        // Snapshot the prior DB state so it can be restored on failure.
        $prior = [
            'version'   => $existing->version,
            'type'      => $existing->type,
            'namespace' => $existing->namespace,
            'path'      => $existing->path,
            'enabled'   => $existing->isEnabled(),
        ];

        // Read before the files are replaced: theme.json names the theme link.
        $oldThemeName = $existing->type === 'theme' ? ThemeAddonRegistrar::themeName($existing->getPath(), $existing->getName()) : null;
        $newThemeName = null;

        $staging = $this->freshStagingPath();
        $extracted = $this->fetchIntoStaging($source, $staging);
        $backup = null;
        $dest = null;
        $destWasCreated = false;

        // A fatal error or the time limit never reaches the catch below.
        $this->undoUpdate = function () use ($existing, $prior, &$dest, &$backup, &$destWasCreated): void {
            $this->restorePreviousVersion($existing, $prior, $dest, $backup, $destWasCreated);
        };
        register_shutdown_function($this->restoreInterrupted(...));

        try {
            $manifest = $this->validator->validate($extracted);
            $this->assertSameAddon($manifest, (string) $existing->registry_id);

            if (AddonVersions::isOlder($manifest->version, $existing->version)) {
                throw new AddonInstallException(__('addons.errors.older_version', ['version' => $manifest->version, 'installed' => $existing->version]));
            }

            $this->assertThemeNameAvailable($manifest, $extracted);
            $newThemeName = $manifest->type === 'theme' ? ThemeAddonRegistrar::themeName($extracted, $manifest->name) : null;

            // A version that renames the theme, or stops being a theme, would
            // leave general.theme pointing at nothing and the site would fall
            // back to the default without anyone choosing it.
            if ($oldThemeName !== null && $oldThemeName !== $newThemeName && $oldThemeName === setting('general.theme', config('themes.default'))) {
                throw new AddonInstallException(__('addons.errors.update_active_theme', ['theme' => $oldThemeName]));
            }

            $root = AddonRoots::root();
            // In place: the entry the addon already has in the root, so the
            // root never holds two copies.
            // A bundled addon is bundled by its folder name, so keep that.
            $dest = AddonRoots::entryFor($existing->getPath())
                ?? $root.'/'.($existing->isBundled() ? basename($existing->getPath()) : $this->safeName($manifest));

            File::ensureDirectoryExists($root);

            // Nothing at $dest to move aside means $backup stays null. Record
            // that, or restorePreviousVersion() leaves the failed new version
            // sitting there.
            $destWasCreated = !file_exists($dest) && !is_link($dest);

            // Move the current version aside instead of deleting it, next to
            // it so rename() stays on one filesystem. A dot name keeps
            // discovery from scanning the backup.
            if (!$destWasCreated) {
                $backup = dirname($dest).'/.'.basename($dest).'.bak-'.time().'-'.uniqid();

                if (!rename($dest, $backup)) {
                    throw new AddonInstallException(sprintf('Failed to stage the current version aside: %s', $manifest->name));
                }
            }

            if (!$this->placeDirectory($extracted, $dest)) {
                throw new AddonInstallException(sprintf('Failed to place addon: %s', $manifest->name));
            }

            $existing->version = $manifest->version;
            // The type picks the root above and the asset links below, so a
            // version that changes it must change the row too.
            $existing->type = $manifest->type;
            $existing->namespace = $manifest->namespace;
            $existing->path = $dest;
            $existing->enabled = $prior['enabled'];
            $existing->save();

            app(AddonDiscoveryService::class)->rebuildCache();
            $this->bustPanelComponentCache();
            // Before the setup, so web and queue workers load the new files. Inside
            // an Octane worker the reload would kill this request during the setup.
            $this->refreshRuntime(reloadOctane: !$this->octane->insideWorker());

            if ($afterPlace instanceof Closure) {
                $afterPlace($existing);
            }
        } catch (Throwable $throwable) {
            $this->undoUpdate = null;
            $this->restorePreviousVersion($existing, $prior, $dest, $backup, $destWasCreated);
            File::deleteDirectory($staging);

            throw $throwable instanceof AddonInstallException
                ? $throwable
                : new AddonInstallException(__('addons.errors.update_failed', ['error' => $throwable->getMessage()]), (int) $throwable->getCode(), $throwable);
        }

        $this->undoUpdate = null;
        File::deleteDirectory($staging);

        if ($backup !== null) {
            $this->removeEntry($backup);
        }

        // The rebuild inside the try ran while both copies existed and may
        // have picked the old one; rebuild again once it is gone.
        if ($this->removeSupersededCopy($prior['path'], $dest)) {
            app(AddonDiscoveryService::class)->rebuildCache();
        }

        $this->linkAssets($existing);
        $this->bustPanelComponentCache();

        try {
            AddonUpdated::dispatch($existing);

            // This process still has the previous version's provider class.
            try {
                app(RunInFreshProcess::class)->handle(['addons:setup', (string) $existing->id, '--updated-from='.$prior['version']]);
            } catch (Throwable $throwable) {
                Log::error(sprintf('AddonRegistry: onUpdate() of the "%s" addon failed: %s', $existing->getName(), $throwable->getMessage()), [
                    'exception' => $throwable,
                ]);
            }
        } finally {
            // After the setup and onUpdate(), so no worker keeps what it loaded before them.
            $this->refreshRuntime();
        }

        return $existing->refresh();
    }

    /**
     * Restore the old version of an update that PHP stopped. Call this before
     * you record the failure. It does nothing when no update is open.
     */
    public function restoreInterrupted(): void
    {
        $undo = $this->undoUpdate;
        $this->undoUpdate = null;

        if (!$undo instanceof Closure) {
            return;
        }

        ini_set('memory_limit', '-1');
        @set_time_limit(0);

        while (DB::transactionLevel() > 0) {
            DB::rollBack();
        }

        $undo();
    }

    /**
     * Restore an addon to its prior version after a failed update: put the
     * backed-up directory back, restore the DB row, rebuild the boot cache, and
     * relink assets. No tables are dropped — a failed update must not uninstall
     * a working addon.
     *
     * @param array{version: ?string, type: string, namespace: string, path: string, enabled: bool} $prior
     */
    private function restorePreviousVersion(Addon $addon, array $prior, ?string $dest, ?string $backup, bool $destWasCreated = false): void
    {
        // Nothing was moved aside because nothing was there: all that has to go
        // is the half-placed new copy.
        if ($destWasCreated && $backup === null && $dest !== null) {
            $this->removeEntry($dest);
        }

        if ($backup !== null && $dest !== null && (is_link($backup) || File::isDirectory($backup))) {
            $this->removeEntry($dest);

            if (!rename($backup, $dest)) {
                // Restore failed (disk full, cross-device, permissions): the DB
                // row below points at $dest which no longer exists. Surface it
                // loudly — the addon needs manual recovery from $backup.
                Log::error(sprintf(
                    'AddonRegistry: failed to restore "%s" from backup after a failed update; backup left at %s',
                    $addon->getName(),
                    $backup,
                ));
            }
        }

        // PHP can stop inside save(): the row is written, the model does not know.
        $addon->syncOriginal();
        $addon->version = $prior['version'];
        $addon->type = $prior['type'];
        $addon->namespace = $prior['namespace'];
        $addon->path = $prior['path'];
        $addon->enabled = $prior['enabled'];
        $addon->save();

        app(AddonDiscoveryService::class)->rebuildCache();
        $this->linkAssets($addon);
        $this->bustPanelComponentCache();
        $this->refreshRuntime();
    }

    /**
     * Staging root for install/update extraction.
     *
     * Kept outside the scanned addons base so half-extracted archives are never
     * picked up by the discovery scanner.
     */
    private function stagingPath(): string
    {
        return (string) config('addons.paths.staging', storage_path('app/addon-staging'));
    }

    /**
     * A staging directory the calling operation owns outright.
     *
     * install() and update() both delete their staging directory when they are
     * done, so they must not share one. Two concurrent operations against the
     * staging root — in production, or two Pest processes under --parallel —
     * would otherwise have the first to finish delete the other's extracted
     * files, and the rename that places the addon fails with "Failed to place
     * addon" for reasons that have nothing to do with the addon.
     */
    private function freshStagingPath(): string
    {
        return $this->stagingPath().'/'.uniqid('op_', true);
    }

    /**
     * Move an extracted addon into place, copying it across if the two paths
     * are on different filesystems.
     *
     * `File::moveDirectory()` is a bare `rename()`, and rename(2) cannot move a
     * directory across a mount point — it fails with EXDEV. Staging lives under
     * `storage/`, while the addon root is documented in config/addons.php as
     * "a persistent writable volume": point it at an actual separate volume and
     * every install fails with "Failed to place addon" for a reason that has
     * nothing to do with the addon. The test suite hits the same wall now that
     * `ubuntu-latest` has moved to the ubuntu-26 image, which mounts /tmp as a
     * tmpfs: the suite's addon root is a temp directory, staging is in the
     * ext4 workspace, and the rename crosses between them.
     *
     * Copy-then-delete is the standard fallback. A partial copy is removed
     * rather than left behind, so a failure never half-places an addon that
     * discovery would then pick up.
     */
    private function placeDirectory(string $from, string $to): bool
    {
        if (File::moveDirectory($from, $to)) {
            return true;
        }

        if (!File::copyDirectory($from, $to)) {
            File::deleteDirectory($to);

            return false;
        }

        File::deleteDirectory($from);

        return true;
    }

    /**
     * Fetch a source into a staging directory the caller owns, taking the
     * directory with it if the fetch fails.
     *
     * The directory has to exist before the source runs, and the callers' own
     * cleanup cannot start until they hold an extracted path — so a fetch that
     * throws (a 404, an empty or oversized download, an archive that is not a
     * zip) lands in the gap between the two. One shared staging directory hid
     * that: the next attempt reused it. One directory per attempt does not, so
     * the failure path has to clean up after itself or every failure orphans
     * another directory that nothing ever sweeps.
     *
     * @throws Throwable whatever the source raised, unchanged
     */
    private function fetchIntoStaging(AddonSource $source, string $staging): string
    {
        // Every install and update passes here, and the download and migrations can
        // outlast a web request's time limit.
        app(TimeLimit::class)->lift();

        File::ensureDirectoryExists($staging);

        try {
            return $source->fetch($staging);
        } catch (Throwable $throwable) {
            File::deleteDirectory($staging);

            throw $throwable;
        }
    }

    private function assertSameAddon(AddonManifest $manifest, ?string $registryId): void
    {
        if ($registryId !== null && strcasecmp($manifest->registryId, $registryId) !== 0) {
            throw new AddonInstallException(__('addons.errors.other_addon', ['actual' => $manifest->registryId, 'expected' => $registryId]));
        }
    }

    /**
     * Derive a filesystem-safe directory name from an addon manifest.
     *
     * Converts the registry_id to a lowercase slug via keyed_str(): slashes
     * become hyphens, non-alphanumeric chars are stripped. A registry_id of
     * "phpvms/vmsacars" produces "phpvms-vmsacars".
     *
     * Falls back to keyed_str() on the manifest name for the edge case of a
     * registry_id that sanitises to nothing, keeping the same guarantee.
     *
     * @throws AddonInstallException when no safe characters remain after sanitisation
     */
    private function safeName(AddonManifest $manifest): string
    {
        // registryId is a non-nullable string, so the old `!== null` guard here
        // could never fail; the empty check below is the one that matters, and
        // an id that sanitises away still falls through to the name.
        $safe = keyed_str(strtolower($manifest->registryId));

        if ($safe !== '') {
            return $safe;
        }

        $safe = keyed_str(strtolower($manifest->name));

        if ($safe === '') {
            throw new AddonInstallException(__('addons.errors.invalid_name', ['name' => $manifest->name]));
        }

        return $safe;
    }

    /**
     * Persist the addon row (enabled) and regenerate the boot cache.
     */
    private function register(AddonManifest $manifest, string $path): Addon
    {
        $addon = Addon::fromManifest($manifest);
        $addon->path = $path;
        $addon->enabled = true;
        $addon->installed_at = now();
        $addon->save();

        app(AddonDiscoveryService::class)->rebuildCache();

        return $addon;
    }

    /**
     * Persist the enabled flag and regenerate the boot cache.
     */
    private function setEnabled(string $name, bool $enabled): void
    {
        $addon = $this->find($name);

        if (!$addon instanceof Addon) {
            return;
        }

        if (!$enabled && ($addon->isBundled() || AddonRoots::isBundledPath($addon->getPath()))) {
            throw new RuntimeException(__('addons.errors.bundled_disable', ['name' => $name]));
        }

        if (!$enabled) {
            $this->assertNotActiveTheme($addon, 'disable');
        }

        $addon->enabled = $enabled;
        $addon->save();

        app(AddonDiscoveryService::class)->rebuildCache();
        $this->bustPanelComponentCache();
        $this->refreshRuntime();
    }

    /**
     * Delete the previous version's directory when an update placed the new
     * one somewhere else. Left behind, the old copy is still a valid addon on
     * disk: once the new one is deleted, discovery finds the old one and the
     * addon comes back.
     *
     * Only a copy inside the addon root is removed, never a bundled copy in modules/.
     *
     * @return bool whether a copy was removed
     */
    private function removeSupersededCopy(string $priorPath, string $dest): bool
    {
        $prior = realpath($priorPath) ?: $priorPath;

        if ($prior === (realpath($dest) ?: $dest) || !File::isDirectory($prior)) {
            return false;
        }

        if (!AddonRoots::contains($prior)) {
            return false;
        }

        return File::deleteDirectory($prior);
    }

    /**
     * Remove a root entry: unlink a symlink, delete a directory.
     *
     * Never File::deleteDirectory() a symlink: it empties the target, which for
     * a dev link is someone's checkout.
     */
    private function removeEntry(string $path): void
    {
        if (is_link($path)) {
            unlink($path);

            return;
        }

        File::deleteDirectory($path);
    }

    /**
     * Refuse a theme addon whose theme name is already used by a folder theme
     * or by another theme addon. Two themes under one name would share one
     * asset link, so the views would come from one addon and the assets from
     * the other.
     *
     * @throws AddonInstallException
     */
    private function assertThemeNameAvailable(AddonManifest $manifest, string $dir): void
    {
        if ($manifest->type !== 'theme') {
            return;
        }

        $name = ThemeAddonRegistrar::themeName($dir, $manifest->name);

        // The name becomes a path segment (the asset link) and is read on every
        // boot, so a name with a slash or ".." must be refused here rather than
        // break boot later.
        try {
            AddonAssetLinker::segment($name);
        } catch (InvalidArgumentException) {
            throw new AddonInstallException(__('addons.errors.invalid_theme_name', ['name' => $name]));
        }

        // Case-insensitive: the asset link name is lowercased.
        $wanted = strtolower($name);

        $takenByAddon = Addon::query()
            ->where('type', 'theme')
            ->where('registry_id', '!=', $manifest->registryId)
            ->get()
            ->contains(fn (Addon $other): bool => strtolower(ThemeAddonRegistrar::themeName($other->getPath(), $other->getName())) === $wanted);

        // Themes configured by hand in config/themes.php. Entries the registrar
        // added for addons are left out: the row check above covers them, and
        // this addon's own entry must not block its update.
        $addonEntries = array_map(strtolower(...), (array) config('themes.addon_themes', []));
        $configured = array_diff(array_map(strtolower(...), array_map(strval(...), array_keys((array) config('themes.themes', [])))), $addonEntries);

        if ($takenByAddon || in_array($wanted, ThemeAddonRegistrar::folderThemeNames(), true) || in_array($wanted, $configured, true)) {
            throw new AddonInstallException(__('addons.errors.theme_exists', ['name' => $name]));
        }
    }

    /**
     * Link an addon's public assets to the assets base ({@see AddonAssetLinker}). A theme's assets are
     * served from the same link.
     */
    private function linkAssets(Addon $addon, ?Closure $onMoved = null): void
    {
        $this->assetLinker->link($addon->getName(), $addon->getPath(), $onMoved);
    }

    /**
     * Refuse to disable or delete the theme the site is using. Without the
     * theme the frontend falls back to another one, which an operator who
     * clicked "disable" on an addon would not expect.
     *
     * @throws RuntimeException
     */
    private function assertNotActiveTheme(Addon $addon, string $action): void
    {
        if ($addon->type !== 'theme') {
            return;
        }

        $themeName = ThemeAddonRegistrar::themeName($addon->getPath(), $addon->getName());

        if ($themeName === setting('general.theme', config('themes.default'))) {
            throw new RuntimeException(__('addons.errors.active_theme_'.$action, ['theme' => $themeName]));
        }
    }

    /**
     * Drop what running PHP still holds from before the change.
     *
     * PHP can reset only its own opcache: another container, or the web server
     * after a console or queue update, needs that done by the host.
     */
    private function refreshRuntime(bool $reloadOctane = true): void
    {
        $this->rebuildLaravelCaches();

        rescue(fn (): int => Artisan::call('view:clear'));
        // Reaches the workers of every container through the shared cache.
        rescue(fn (): int => Artisan::call('queue:restart'));

        // Last in the request: FrankenPHP restarts its threads on a reset, and
        // kills a request that still runs a few seconds later.
        if (function_exists('opcache_reset')) {
            app()->terminating(static fn (): bool => @opcache_reset());
        }

        if ($reloadOctane) {
            $this->octane->reload();
        }
    }

    /**
     * Rebuild the config, route and event caches that exist, in a new process
     * that sees the addon files as they are now. A site without one stays so.
     */
    private function rebuildLaravelCaches(): void
    {
        $cached = array_filter([
            'config' => app()->configurationIsCached(),
            'route'  => app()->routesAreCached(),
            'event'  => app()->eventsAreCached(),
        ]);

        foreach (array_keys($cached) as $cache) {
            try {
                app(RunInFreshProcess::class)->handle([$cache.':cache']);
            } catch (Throwable $throwable) {
                // No cache is slow; a stale one breaks the site.
                Log::warning(sprintf('AddonRegistry: could not rebuild the %s cache, clearing it: %s', $cache, $throwable->getMessage()));
                rescue(fn (): int => Artisan::call($cache.':clear'));
            }
        }
    }

    /**
     * Invalidate Filament's per-panel component cache after an addon state
     * change. Module Filament components are discovered into the admin panel at
     * registration (see AdminPanelProvider); once an operator has run
     * `filament:cache-components`, that cache is authoritative and Filament
     * skips rediscovery — so a newly enabled/disabled/installed/updated/deleted
     * module would otherwise keep serving its stale cached component list.
     * Clearing the cached panel files forces rediscovery on the next request;
     * operators re-run `filament:cache-components` to restore the optimization.
     *
     * Runs on every transition (not on passive boot-cache rebuilds) so a
     * freshly built component cache on a cold deploy is never wiped.
     */
    private function bustPanelComponentCache(): void
    {
        $dir = (config('filament.cache_path') ?? base_path('bootstrap/cache/filament')).'/panels';

        if (File::isDirectory($dir)) {
            File::cleanDirectory($dir);
        }
    }
}
