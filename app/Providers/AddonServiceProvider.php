<?php

declare(strict_types=1);

namespace App\Providers;

use App\Features\Addons\AddonAutoLoader;
use App\Features\Addons\AddonRegistry;
use App\Features\Addons\Services\AddonDiscoveryService;
use App\Features\Addons\Support\AddonAssetLinker;
use App\Features\Addons\Support\AutoloadGuard;
use App\Features\Addons\Support\BootCache;
use App\Features\Addons\Support\BundledAddonLinker;
use App\Features\Addons\Support\ManifestParser;
use App\Features\Addons\Support\ManifestSchema;
use App\Features\Addons\Support\ManifestSchemaValidator;
use App\Features\Addons\Support\ThemeAddonRegistrar;
use App\Features\Setup\Enums\RunStatus;
use App\Features\Setup\Support\SetupRunState;
use App\Support\RegistersApiScopes;
use Illuminate\Console\Events\CommandFinished;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;
use Override;
use Throwable;

/**
 * Wires the addon engine into application boot.
 *
 * register() handles all engine wiring so that addon service providers are
 * registered before Filament panels resolve (D2-10):
 *  1. Binds all engine singletons (Octane-safe: stateless services).
 *  2. At non-console boot: runs the classmap-authoritative guard (LOAD-08).
 *     Skipped in console (D-17) to avoid blocking migrate/install/tests.
 *  3. Runs the AddonLoader in all contexts so artisan sees addon
 *     commands and migrations (D2-11). No-ops on empty cache.
 *
 * Modules own their Filament UI via their own panel (see
 * App\Contracts\Modules\PanelProvider); the engine no longer injects module
 * Filament components into the core admin/system panels.
 *
 * boot() auto-primes the boot cache when absent/stale (D2-09). This is the
 * only step that queries the database, so it is deferred out of register()
 * — no DB access belongs in the register phase. The loader in register()
 * reads the file cache (DB-free), so a stale cache self-heals on the next
 * request after boot() rewrites it.
 */
class AddonServiceProvider extends ServiceProvider
{
    use RegistersApiScopes;

    /**
     * Bind engine services and run the addon loader.
     *
     * All singletons are Octane-safe: no mutable instance properties.
     */
    #[Override]
    public function register(): void
    {
        $this->optimizes(optimize: 'addons:cache');

        // Any cache clear replaces the boot cache too. Rebuilt in place and not deleted,
        // so queue and scheduler, which do not build it, are never left without addons.
        // `cache:clear` covers `optimize:clear`, which runs it.
        Event::listen('cache:cleared', $this->rebuildBootCache(...));
        Event::listen(function (CommandFinished $event): void {
            if ($event->command === 'config:clear') {
                $this->rebuildBootCache();
            }
        });

        // ── Phase 1 singletons ──────────────────────────────────────────────
        $this->app->singleton(BootCache::class);
        $this->app->singleton(ManifestParser::class);
        // Scoped: memoises the decoded schema, which Octane must not carry across requests.
        $this->app->scoped(ManifestSchema::class);
        $this->app->scoped(ManifestSchemaValidator::class);
        $this->app->singleton(AutoloadGuard::class);
        $this->app->singleton(AddonDiscoveryService::class);

        // ── Phase 2 singletons ──────────────────────────────────────────────
        $this->app->singleton(AddonAutoLoader::class);
        $this->app->singleton(AddonAssetLinker::class, fn (): AddonAssetLinker => AddonAssetLinker::fromConfig());
        $this->app->singleton(ThemeAddonRegistrar::class);
        $this->app->singleton(AddonRegistry::class);

        // ── Non-console: autoload guard ─────────────────────────────────────
        // D-17: skip in console contexts (migrate/install/tests).
        if (!$this->app->runningInConsole()) {
            // LOAD-08 provider-level guard: halts boot before any runtime addPsr4 when
            // classmap-authoritative is active. Intentionally duplicated — the loader's
            // internal guard re-checks the resolved ClassLoader instance; this provider-level
            // call is the boot-halt fence that fires BEFORE the loader runs at all.
            $this->app->make(AutoloadGuard::class)->assertRuntimeAutoloadSupported();
        }

        // The copies are not committed. Made before the loader, so a console run
        // such as `migrate` boots the bundled addons and finds their migrations.
        // Not under tests: this runs before they move the addon root, so it would
        // replace a contributor's dev links with copies.
        if ($this->app->runningInConsole() && !$this->app->runningUnitTests()) {
            try {
                $this->app->make(BundledAddonLinker::class)->link();
            } catch (Throwable $throwable) {
                Log::error('Copying the bundled addons failed: '.$throwable->getMessage());
            }
        }

        // ── Loader: runs in ALL contexts (D2-11) ────────────────────────────
        // Registers addon PSR-4 namespaces + service providers from the boot
        // cache. Empty cache → no-op. Console needs this for commands/migrations.
        // The loader contains its own guard call (re-checks the resolved ClassLoader);
        // both guards are intentional — see provider-level comment above (LOAD-08).
        $this->app->make(AddonAutoLoader::class)->register($this->app);

        // Before igaster's boot() scans themes, so theme addons are included.
        $this->app->make(ThemeAddonRegistrar::class)->register();
    }

    /**
     * Auto-prime the boot cache when it is absent or has a stale schema (D2-09).
     *
     * Deferred to boot() because primeIfNeeded() reconciles the addons table —
     * the only database access in this provider — and no DB query belongs in the
     * register phase. Skipped in console (D-17) to avoid blocking migrate/install/tests.
     */
    public function boot(): void
    {
        if (!$this->app->runningInConsole() && !$this->setupRunActive()) {
            $this->app->make(AddonDiscoveryService::class)->primeIfNeeded();
        }
    }

    private function rebuildBootCache(): void
    {
        // Without the database the old list is the better one.
        if (!$this->setupRunActive() && installed()) {
            rescue(fn () => $this->app->make(AddonDiscoveryService::class)->run());
        }
    }

    /**
     * The engine's addon_cache step rebuilds the cache; a mid-migrate upsert
     * would write columns that do not exist yet. A corrupt state file never blocks boot.
     */
    private function setupRunActive(): bool
    {
        try {
            $status = $this->app->make(SetupRunState::class)->read()?->status;
        } catch (Throwable) {
            return false;
        }

        return $status !== null && $status !== RunStatus::Done;
    }
}
