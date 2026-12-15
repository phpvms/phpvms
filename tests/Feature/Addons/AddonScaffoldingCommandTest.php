<?php

declare(strict_types=1);

use App\Events\AddonInstalled;
use App\Features\Addons\AddonAutoLoader;
use App\Features\Addons\AddonRegistry;
use App\Features\Addons\Services\AddonDiscoveryService;
use App\Features\Addons\Support\BootCache;
use App\Features\Addons\Support\ManifestParser;
use App\Hooks\Filters\FilterPirepDetailTabs;
use App\Hooks\Slots\SlotPirepDetail;
use App\Models\Addon;
use App\Models\User;
use Illuminate\Support\Facades\File;
use Symfony\Component\Console\Exception\RuntimeException;

function scaffoldAddon(string $root, string $registryId, string $name, string $namespace, string $autoload): string
{
    $path = $root.'/'.keyed_str(strtolower($registryId));
    File::ensureDirectoryExists($path);
    File::put($path.'/manifest.json', json_encode([
        'name'        => $name,
        'registry_id' => $registryId,
        'providers'   => [],
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    File::put($path.'/composer.json', json_encode([
        'name'     => 'test/'.strtolower($name),
        'autoload' => ['psr-4' => [$namespace.'\\' => $autoload]],
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

    Addon::factory()->create([
        'name'        => $name,
        'registry_id' => $registryId,
        'namespace'   => $namespace,
        'path'        => $path,
        'enabled'     => true,
    ]);

    return $path;
}

beforeEach(function (): void {
    $this->scaffoldRoot = sys_get_temp_dir().'/phpvms-addon-scaffold-'.uniqid('', true);
    File::ensureDirectoryExists($this->scaffoldRoot);
    config(['addons.paths.root' => $this->scaffoldRoot]);
});

afterEach(function (): void {
    File::deleteDirectory($this->scaffoldRoot);
});

it('creates the Filament provider in the Composer app layout and custom namespace', function (): void {
    $path = scaffoldAddon($this->scaffoldRoot, 'test/app-demo', 'AppDemo', 'Vendor\\Custom', 'app/');

    $this->artisan('addon:setup-filament', ['registryId' => 'test/app-demo'])->assertSuccessful();

    $provider = $path.'/app/Providers/Filament/AdminPanelProvider.php';
    $manifest = File::json($path.'/manifest.json');

    expect($provider)->toBeFile()
        ->and(File::get($provider))->toContain('namespace Vendor\\Custom\\Providers\\Filament;')
        ->and($manifest['providers'])->toBe(['Vendor\\Custom\\Providers\\Filament\\AdminPanelProvider']);

    $this->artisan('addon:setup-filament', ['registryId' => 'test/app-demo'])
        ->expectsOutputToContain('Refusing to overwrite')
        ->assertFailed();

    expect(File::json($path.'/manifest.json')['providers'])->toBe(['Vendor\\Custom\\Providers\\Filament\\AdminPanelProvider']);

    app(AddonDiscoveryService::class)->rebuildCache();
    app(AddonAutoLoader::class)->register(app());

    expect(app()->getProvider('Vendor\\Custom\\Providers\\Filament\\AdminPanelProvider'))->not->toBeNull();
});

it('creates a minimal app-layout addon that can autoload and boot its provider', function (): void {
    $this->artisan('addon:make', ['registryId' => 'acme/flight-tools', 'name' => 'Flight Tools'])
        ->expectsOutputToContain('Admin > Add-ons')
        ->assertSuccessful();

    $path = $this->scaffoldRoot.'/acme-flight-tools';
    $manifest = app(ManifestParser::class)->parse($path);

    expect($manifest)->not->toBeNull()
        ->and($manifest->layout)->toBe('app')
        ->and($manifest->alias)->toBe('flight-tools')
        ->and($manifest->registryId)->toBe('acme/flight-tools')
        ->and($manifest->namespace)->toBe('Modules\\FlightTools')
        ->and($manifest->providers)->toBe(['Modules\\FlightTools\\Providers\\FlightToolsServiceProvider'])
        ->and($path.'/app/Providers/FlightToolsServiceProvider.php')->toBeFile();

    app(AddonAutoLoader::class)->registerClasses($manifest);
    $provider = $manifest->providers[0];
    app()->register($provider);

    expect(class_exists($provider))->toBeTrue()
        ->and(app()->getProvider($provider))->not->toBeNull();
});

it('refuses to overwrite a new addon or escape the addon root', function (): void {
    $this->artisan('addon:make', ['registryId' => 'acme/safe-addon', 'name' => 'Safe Addon'])->assertSuccessful();
    $provider = $this->scaffoldRoot.'/acme-safe-addon/app/Providers/SafeAddonServiceProvider.php';
    File::put($provider, 'keep me');

    $this->artisan('addon:make', ['registryId' => 'acme/safe-addon', 'name' => 'Renamed Addon'])->assertFailed();
    $this->artisan('addon:make', ['registryId' => 'acme/outside', 'name' => '../outside'])->assertFailed();

    expect(File::get($provider))->toBe('keep me')
        ->and($this->scaffoldRoot.'/acme-outside')->not->toBeDirectory();
});

it('requires a canonical registry ID and prevents identity and path collisions', function (): void {
    expect(fn () => $this->artisan('addon:make', ['name' => 'Missing ID']))
        ->toThrow(RuntimeException::class, 'missing: "registryId"')
        ->and(fn () => $this->artisan('addon:make', ['registryId' => 'acme/missing-name']))
        ->toThrow(RuntimeException::class, 'missing: "name"');

    foreach (['acme', 'php', 'acme/dispatch/extra', 'acme dispatch/name', '../dispatch', 'Acme/Dispatch'] as $registryId) {
        $this->artisan('addon:make', ['registryId' => $registryId, 'name' => 'Invalid'])
            ->expectsOutputToContain('Invalid registry ID')
            ->assertFailed();
    }

    $this->artisan('addon:make', ['registryId' => 'acme/alpha', 'name' => 'Alpha'])->assertSuccessful();
    $this->artisan('addon:make', ['registryId' => 'acme/alpha', 'name' => 'Renamed Alpha'])->assertFailed();
    $this->artisan('addon:make', ['registryId' => 'other/beta', 'name' => 'Beta'])->assertSuccessful();

    Addon::factory()->create(['registry_id' => 'db/owned', 'path' => $this->scaffoldRoot.'/missing']);
    $this->artisan('addon:make', ['registryId' => 'db/owned', 'name' => 'Database Owned'])
        ->expectsOutputToContain('already exists')
        ->assertFailed();

    $this->artisan('addon:make', ['registryId' => 'acme/foo.bar', 'name' => 'Dot Path'])->assertSuccessful();
    $this->artisan('addon:make', ['registryId' => 'acme/foo-bar', 'name' => 'Dash Path'])
        ->expectsOutputToContain('Refusing to overwrite')
        ->assertFailed();

    expect($this->scaffoldRoot.'/acme-alpha')->toBeDirectory()
        ->and($this->scaffoldRoot.'/other-beta')->toBeDirectory()
        ->and($this->scaffoldRoot.'/db-owned')->not->toBeDirectory()
        ->and($this->scaffoldRoot.'/acme-foo-bar')->toBeDirectory();
});

it('generates every addon class in an app layout and refuses reruns', function (): void {
    $this->artisan('addon:make', [
        'registryId' => 'acme/dispatch',
        'name'       => 'Acme Dispatch',
    ])->assertSuccessful();

    $path = $this->scaffoldRoot.'/acme-dispatch';
    app(AddonDiscoveryService::class)->discoverNewAddons();
    app(AddonRegistry::class)->enable('Acme Dispatch');

    $this->artisan('addon:setup-filament', ['registryId' => 'acme/dispatch'])->assertSuccessful();
    $this->artisan('addon:make-hook', [
        'registryId' => 'acme/dispatch',
        'name'       => 'ShowDispatchNotice',
        'hook'       => SlotPirepDetail::class,
    ])->assertSuccessful();
    $this->artisan('addon:make-filter', [
        'registryId' => 'acme/dispatch',
        'name'       => 'ChangePirepTabs',
        'filter'     => FilterPirepDetailTabs::class,
    ])->assertSuccessful();
    $this->artisan('addon:make-listener', [
        'registryId' => 'acme/dispatch',
        'name'       => 'OnAddonInstalled',
        'event'      => AddonInstalled::class,
    ])->assertSuccessful();
    $this->artisan('addon:make-settings', [
        'registryId' => 'acme/dispatch',
        'name'       => 'GeneralSettings',
    ])->expectsOutputToContain('registerSettings()')->assertSuccessful();
    $this->artisan('addon:make-policy', [
        'registryId' => 'acme/dispatch',
        'name'       => 'UserPolicy',
        'model'      => User::class,
    ])->assertSuccessful();

    expect(File::json($path.'/manifest.json')['registry_id'])->toBe('acme/dispatch')
        ->and(File::json($path.'/composer.json')['name'])->toBe('acme/dispatch')
        ->and($path.'/app/Hooks/ShowDispatchNotice.php')->toBeFile()
        ->and(File::get($path.'/app/Hooks/ShowDispatchNotice.php'))->toContain('namespace Modules\\AcmeDispatch\\Hooks;')
        ->and(File::get($path.'/app/Hooks/ShowDispatchNotice.php'))->toContain('use App\\Hooks\\Slots\\SlotPirepDetail as Target;')
        ->and($path.'/app/Hooks/ChangePirepTabs.php')->toBeFile()
        ->and(File::get($path.'/app/Hooks/ChangePirepTabs.php'))->toContain('use App\\Hooks\\Filters\\FilterPirepDetailTabs as Target;')
        ->and($path.'/app/Listeners/OnAddonInstalled.php')->toBeFile()
        ->and(File::get($path.'/app/Listeners/OnAddonInstalled.php'))->toContain('use App\\Events\\AddonInstalled as Target;')
        ->and($path.'/app/Settings/GeneralSettings.php')->toBeFile()
        ->and($path.'/app/Policies/UserPolicy.php')->toBeFile()
        ->and(File::get($path.'/app/Policies/UserPolicy.php'))->toContain('use App\\Models\\User as Target;');

    app(AddonDiscoveryService::class)->rebuildCache();
    $cached = app(BootCache::class)->enabled()->firstWhere(fn ($entry): bool => $entry->registryId === 'acme/dispatch');
    app(AddonAutoLoader::class)->register(app());

    expect($cached)->not->toBeNull()
        ->and($cached->discovered['hooks'])->toContain(
            'Modules\\AcmeDispatch\\Hooks\\ChangePirepTabs',
            'Modules\\AcmeDispatch\\Hooks\\ShowDispatchNotice',
        )
        ->and($cached->discovered['listeners'])->toContain('Modules\\AcmeDispatch\\Listeners\\OnAddonInstalled')
        ->and($cached->discovered['policies'])->toContain('Modules\\AcmeDispatch\\Policies\\UserPolicy')
        ->and(class_exists('Modules\\AcmeDispatch\\Hooks\\ShowDispatchNotice'))->toBeTrue()
        ->and(class_exists('Modules\\AcmeDispatch\\Hooks\\ChangePirepTabs'))->toBeTrue()
        ->and(class_exists('Modules\\AcmeDispatch\\Listeners\\OnAddonInstalled'))->toBeTrue()
        ->and(class_exists('Modules\\AcmeDispatch\\Settings\\GeneralSettings'))->toBeTrue()
        ->and(class_exists('Modules\\AcmeDispatch\\Policies\\UserPolicy'))->toBeTrue()
        ->and(app()->getProvider('Modules\\AcmeDispatch\\Providers\\Filament\\AdminPanelProvider'))->not->toBeNull();

    foreach ([
        ['addon:make', ['registryId' => 'acme/dispatch', 'name' => 'Acme Dispatch']],
        ['addon:setup-filament', ['registryId' => 'acme/dispatch']],
        ['addon:make-hook', ['registryId' => 'acme/dispatch', 'name' => 'ShowDispatchNotice', 'hook' => SlotPirepDetail::class]],
        ['addon:make-filter', ['registryId' => 'acme/dispatch', 'name' => 'ChangePirepTabs', 'filter' => FilterPirepDetailTabs::class]],
        ['addon:make-listener', ['registryId' => 'acme/dispatch', 'name' => 'OnAddonInstalled', 'event' => AddonInstalled::class]],
        ['addon:make-settings', ['registryId' => 'acme/dispatch', 'name' => 'GeneralSettings']],
        ['addon:make-policy', ['registryId' => 'acme/dispatch', 'name' => 'UserPolicy', 'model' => User::class]],
    ] as [$command, $arguments]) {
        $this->artisan($command, $arguments)
            ->expectsOutputToContain('Refusing to overwrite')
            ->assertFailed();
    }

    $this->artisan('addon:make-settings', [
        'registryId' => 'Acme Dispatch',
        'name'       => 'NameOnly',
    ])->expectsOutputToContain('registry ID [Acme Dispatch] was not found')->assertFailed();
    $this->artisan('addon:make-settings', [
        'registryId' => 'acme/dispatch',
        'name'       => '../Outside',
    ])->assertFailed();
});

it('preserves a root Composer layout and custom namespace for generated code', function (): void {
    $path = scaffoldAddon($this->scaffoldRoot, 'test/generators-root', 'GeneratorsRoot', 'Vendor\\GeneratorsRoot', '.');

    $this->artisan('addon:setup-filament', ['registryId' => 'test/generators-root'])->assertSuccessful();
    $this->artisan('addon:make-listener', [
        'registryId' => 'test/generators-root',
        'name'       => 'InstalledListener',
        'event'      => AddonInstalled::class,
    ])->assertSuccessful();
    $this->artisan('addon:make-policy', [
        'registryId' => 'test/generators-root',
        'name'       => 'GeneratedUserPolicy',
        'model'      => User::class,
    ])->assertSuccessful();

    expect($path.'/Providers/Filament/AdminPanelProvider.php')->toBeFile()
        ->and($path.'/Listeners/InstalledListener.php')->toBeFile()
        ->and($path.'/Policies/GeneratedUserPolicy.php')->toBeFile()
        ->and($path.'/app')->not->toBeDirectory();

    app(AddonDiscoveryService::class)->rebuildCache();
    $cached = app(BootCache::class)->enabled()->firstWhere(fn ($entry): bool => $entry->namespace === 'Vendor\\GeneratorsRoot');
    app(AddonAutoLoader::class)->register(app());

    $manifest = app(ManifestParser::class)->parse($path);

    expect($manifest->layout)->toBe('root')
        ->and($cached)->not->toBeNull()
        ->and($cached->discovered['listeners'])->toContain('Vendor\\GeneratorsRoot\\Listeners\\InstalledListener')
        ->and($cached->discovered['policies'])->toContain('Vendor\\GeneratorsRoot\\Policies\\GeneratedUserPolicy')
        ->and(class_exists('Vendor\\GeneratorsRoot\\Providers\\Filament\\AdminPanelProvider'))->toBeTrue()
        ->and(class_exists('Vendor\\GeneratorsRoot\\Listeners\\InstalledListener'))->toBeTrue()
        ->and(class_exists('Vendor\\GeneratorsRoot\\Policies\\GeneratedUserPolicy'))->toBeTrue()
        ->and(app()->getProvider('Vendor\\GeneratorsRoot\\Providers\\Filament\\AdminPanelProvider'))->not->toBeNull();
});

it('rejects target classes that do not match the generator contract', function (): void {
    scaffoldAddon($this->scaffoldRoot, 'test/wrong-targets', 'WrongTargets', 'Vendor\\WrongTargets', 'app/');

    $this->artisan('addon:make-hook', [
        'registryId' => 'test/wrong-targets',
        'name'       => 'WrongHook',
        'hook'       => User::class,
    ])->assertFailed();
    $this->artisan('addon:make-policy', [
        'registryId' => 'test/wrong-targets',
        'name'       => 'WrongPolicy',
        'model'      => AddonInstalled::class,
    ])->assertFailed();
});

it('rejects an addon name whose namespace another addon already uses', function (): void {
    $this->artisan('addon:make', ['registryId' => 'acme/tools', 'name' => 'Flight Tools'])->assertSuccessful();

    $this->artisan('addon:make', ['registryId' => 'other/tools', 'name' => 'Flight Tools'])
        ->expectsOutputToContain('Modules\\FlightTools')
        ->assertFailed();

    Addon::factory()->create(['registry_id' => 'db/ops', 'namespace' => 'Modules\\DbOps', 'path' => $this->scaffoldRoot.'/missing']);
    $this->artisan('addon:make', ['registryId' => 'acme/db-ops', 'name' => 'Db Ops'])
        ->expectsOutputToContain('Modules\\DbOps')
        ->assertFailed();

    $this->artisan('addon:make', ['registryId' => 'acme/awards', 'name' => 'Awards'])
        ->expectsOutputToContain('Modules\\Awards')
        ->assertFailed();

    expect($this->scaffoldRoot.'/other-tools')->not->toBeDirectory()
        ->and($this->scaffoldRoot.'/acme-db-ops')->not->toBeDirectory()
        ->and($this->scaffoldRoot.'/acme-awards')->not->toBeDirectory();
});

it('rejects class names that clash with the stub imports', function (): void {
    scaffoldAddon($this->scaffoldRoot, 'test/clashes', 'Clashes', 'Vendor\\Clashes', 'app/');

    $this->artisan('addon:make-settings', ['registryId' => 'test/clashes', 'name' => 'AddonSettings'])->assertFailed();
    $this->artisan('addon:make-hook', ['registryId' => 'test/clashes', 'name' => 'RenderListener', 'hook' => SlotPirepDetail::class])->assertFailed();
    $this->artisan('addon:make-listener', ['registryId' => 'test/clashes', 'name' => 'target', 'event' => AddonInstalled::class])->assertFailed();

    expect($this->scaffoldRoot.'/test-clashes/app/Settings/AddonSettings.php')->not->toBeFile()
        ->and($this->scaffoldRoot.'/test-clashes/app/Hooks/RenderListener.php')->not->toBeFile()
        ->and($this->scaffoldRoot.'/test-clashes/app/Listeners/Target.php')->not->toBeFile();
});

it('rejects hook points as event listener targets', function (): void {
    scaffoldAddon($this->scaffoldRoot, 'test/hook-listener', 'HookListener', 'Vendor\\HookListener', 'app/');

    $this->artisan('addon:make-listener', [
        'registryId' => 'test/hook-listener',
        'name'       => 'ShowNotice',
        'event'      => SlotPirepDetail::class,
    ])->expectsOutputToContain('addon:make-hook')->assertFailed();

    expect($this->scaffoldRoot.'/test-hook-listener/app/Listeners/ShowNotice.php')->not->toBeFile();
});
