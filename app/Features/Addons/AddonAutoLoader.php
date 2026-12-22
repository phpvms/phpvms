<?php

declare(strict_types=1);

namespace App\Features\Addons;

use App\Contracts\Addons\AddonServiceProvider;
use App\Exceptions\AutoloadModeException;
use App\Features\Addons\Models\AddonBootCache;
use App\Features\Addons\Models\AddonManifest;
use App\Features\Addons\Support\AddonQuarantine;
use App\Features\Addons\Support\AutoloadGuard;
use App\Features\Addons\Support\BootCache;
use Composer\Autoload\ClassLoader;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * Runtime PSR-4 + service-provider registration for enabled addons.
 *
 * Called once per worker/boot cycle (after the boot cache has been primed)
 * to register each enabled addon's namespace with Composer's ClassLoader and
 * boot its declared service providers.
 *
 * Stateless and Octane-safe: no mutable instance properties. The same instance
 * may be reused across requests without side-effects — all state lives in
 * Composer's global loader and Laravel's provider registry.
 *
 * Ordering invariant (LOAD-*):
 *   1. Resolve enabled addon rows from the boot cache (DB-free hot path).
 *   2. Capture Composer's ClassLoader from the autoload stack.
 *   3. Assert classmap-authoritative guard ONCE, BEFORE any addPsr4() call.
 *   4. For each row: register PSR-4, require autoload.files, then register
 *      service providers. Files load after PSR-4 so a module helpers.php may
 *      reference the addon's own classes; they load before providers so a
 *      provider can rely on those global helpers.
 */
class AddonAutoLoader
{
    public function __construct(
        private readonly BootCache $registry,
        private readonly AutoloadGuard $guard,
    ) {}

    /**
     * Register all enabled addons: PSR-4 namespaces + service providers.
     *
     * Accepts an optional $loader for testing (avoids polluting the real autoloader).
     *
     * @throws AutoloadModeException when classmap-authoritative mode detected
     * @throws RuntimeException      when the Composer ClassLoader cannot be found
     */
    public function register(Application $app, ?ClassLoader $loader = null): void
    {
        $rows = $this->registry->enabled();

        if ($rows->isEmpty()) {
            return;
        }

        $loader ??= $this->classLoader();

        // Guard must run once, before the first addPsr4() call (LOAD-*, D-16).
        $this->guard->assertRuntimeAutoloadSupported($loader);

        foreach ($rows as $entry) {
            // Missing on disk (deleted files / broken symlink): don't load a
            // phantom addon. A stale boot-cache row with a vanished path loads
            // nothing useful and would otherwise emit a misleading
            // "not a ServiceProvider" warning when its provider class fails to
            // autoload.
            if ($entry->autoloadPath !== '' && !is_dir($entry->autoloadPath)) {
                Log::warning(sprintf(
                    'AddonAutoLoader: skipping addon "%s" — autoload path missing on disk: %s',
                    $entry->namespace,
                    $entry->autoloadPath,
                ));

                continue;
            }

            $this->registerPsr4($loader, $entry);
            $this->loadAutoloadFiles($entry);
            $this->registerProviders($app, $entry);
        }
    }

    /**
     * Register just the class autoloading (PSR-4 namespace + autoload files) for
     * a single addon described by its manifest — without registering its service
     * providers.
     *
     * Used when an addon's classes must be resolvable outside the boot-cache
     * path: notably running its database seeders during install/update, where the
     * addon may be enabled in the DB but absent from (or stale in) the boot cache,
     * so AddonServiceProvider::register() never registered its namespace. Without
     * this, a seeder that references the addon's own models throws a
     * class-not-found. Idempotent and Octane-safe (addPsr4 is additive, files are
     * require_once-guarded).
     */
    public function registerClasses(AddonManifest $manifest): void
    {
        if ($manifest->namespace !== '' && $manifest->autoloadPath !== '') {
            $this->classLoader()->addPsr4(rtrim($manifest->namespace, '\\').'\\', $manifest->autoloadPath);
        }

        foreach ($manifest->files as $file) {
            if ($file !== '' && is_file($file)) {
                require_once $file;
            }
        }
    }

    /**
     * Return this application's Composer ClassLoader.
     *
     * Composer's ClassLoader is not a singleton, and phar-distributed tools
     * (PHPStan, PHPUnit) register their own — usually *prepended*, so it sits
     * ahead of ours in the autoload stack. Picking the first loader off that
     * stack therefore returns the tool's loader rather than ours, which is
     * doubly wrong: its classmap is authoritative (tripping the mode guard
     * with a message about an autoloader that was never the problem), and any
     * addPsr4() call lands on a loader that is discarded when the tool exits,
     * so addons silently fail to load.
     *
     * getRegisteredLoaders() is keyed by vendor directory and only ever
     * contains loaders booted from a real vendor/autoload.php, so looking ours
     * up by path identifies it unambiguously. The stack scan stays as a
     * fallback for the case where our loader was registered without going
     * through Composer's initializer (as some test harnesses do).
     *
     * @throws RuntimeException when no ClassLoader is found
     */
    public function classLoader(): ClassLoader
    {
        $loaders = ClassLoader::getRegisteredLoaders();
        $ours = $loaders[base_path('vendor')] ?? null;

        if ($ours instanceof ClassLoader) {
            return $ours;
        }

        foreach (spl_autoload_functions() as $entry) {
            if (is_array($entry) && $entry[0] instanceof ClassLoader) {
                return $entry[0];
            }
        }

        throw new RuntimeException('Composer ClassLoader not found in autoload stack');
    }

    /**
     * Register a single addon's PSR-4 namespace with the ClassLoader.
     *
     * Normalises the namespace prefix to end with exactly one trailing backslash.
     * Uses addPsr4() (not prependPsr4()) so core mappings retain precedence (PITFALLS #7).
     */
    private function registerPsr4(ClassLoader $loader, AddonBootCache $entry): void
    {
        if ($entry->namespace === '' || $entry->autoloadPath === '') {
            return;
        }

        $prefix = rtrim($entry->namespace, '\\').'\\';

        // addPsr4() appends, so every boot in a long-lived process (Octane, a
        // test worker) would add the same directory again.
        if (in_array($entry->autoloadPath, $loader->getPrefixesPsr4()[$prefix] ?? [], true)) {
            return;
        }

        // Composer tolerates non-existent paths; stale-path rows simply load nothing.
        $loader->addPsr4($prefix, $entry->autoloadPath);
    }

    /**
     * Require each composer `autoload.files` entry declared by the addon.
     *
     * Mirrors the root project's `app/helpers.php` autoload for modules: global
     * functions defined in a module's helpers file become available at runtime.
     *
     * Uses require_once guarded by is_file() so repeated registration in the
     * same process (Octane worker reuse) cannot "cannot redeclare function" —
     * and stale paths are skipped, consistent with registerPsr4().
     */
    private function loadAutoloadFiles(AddonBootCache $entry): void
    {
        foreach ($entry->files as $file) {
            if ($file === '') {
                continue;
            }

            if (!is_file($file)) {
                continue;
            }

            require_once $file;
        }
    }

    /**
     * Register all service providers declared by a single addon entry.
     *
     * Each declared class must extend the addon base provider before it is
     * registered: a manifest is addon-controlled input, so a crafted
     * `providers` entry must never be able to instantiate an arbitrary class.
     * A provider that extends anything else, or whose class cannot be loaded
     * (for example a parent class that no longer exists), is not registered.
     * The addon is quarantined once the application has booted: in the register
     * phase the database and notifications are not ready to use.
     *
     * Laravel deduplicates already-registered providers by class, so calling
     * this method multiple times for the same entry is idempotent and Octane-safe.
     */
    private function registerProviders(Application $app, AddonBootCache $entry): void
    {
        foreach ($entry->providers as $providerClass) {
            if ($providerClass === '') {
                continue;
            }

            try {
                $failure = is_a($providerClass, AddonServiceProvider::class, true) ? null : new RuntimeException(sprintf('The provider %s must extend %s.', $providerClass, AddonServiceProvider::class));
            } catch (Throwable $throwable) {
                $failure = new RuntimeException(sprintf('The provider %s could not be loaded (%s). It must extend %s.', $providerClass, $throwable->getMessage(), AddonServiceProvider::class), 0, $throwable);
            }

            if ($failure instanceof Throwable) {
                Log::warning(sprintf(
                    'AddonAutoLoader: skipping provider "%s" for addon "%s": %s',
                    $providerClass,
                    $entry->namespace,
                    $failure->getMessage(),
                ));

                $app->booted(function () use ($app, $entry, $providerClass, $failure): void {
                    $app->make(AddonQuarantine::class)->handle($entry->namespace, $entry->alias ?? $entry->name, 'provider '.$providerClass, $failure);
                });

                continue;
            }

            $app->register($providerClass);
        }
    }
}
