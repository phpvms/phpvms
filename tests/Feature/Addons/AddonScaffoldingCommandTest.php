<?php

declare(strict_types=1);

use App\Events\AddonInstalled;
use App\Features\Addons\AddonAutoLoader;
use App\Features\Addons\Services\AddonDiscoveryService;
use App\Features\Addons\Support\BootCache;
use App\Features\Addons\Support\ManifestParser;
use App\Hooks\Filters\FilterPirepDetailTabs;
use App\Hooks\Slots\SlotPirepDetail;
use App\Models\Addon;
use App\Models\User;
use Illuminate\Support\Facades\File;

function scaffoldAddon(string $root, string $name, string $namespace, string $autoload): string
{
    $path = $root.'/'.strtolower($name);
    File::ensureDirectoryExists($path);
    File::put($path.'/manifest.json', json_encode([
        'name'        => $name,
        'registry_id' => 'test/'.strtolower($name),
        'providers'   => [],
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    File::put($path.'/composer.json', json_encode([
        'name'     => 'test/'.strtolower($name),
        'autoload' => ['psr-4' => [$namespace.'\\' => $autoload]],
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

    Addon::factory()->create([
        'name'        => $name,
        'registry_id' => 'test/'.strtolower($name),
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
    $path = scaffoldAddon($this->scaffoldRoot, 'AppDemo', 'Vendor\\Custom', 'app/');

    $this->artisan('addon:setup-filament', ['module' => 'AppDemo'])->assertSuccessful();

    $provider = $path.'/app/Providers/Filament/AdminPanelProvider.php';
    $manifest = File::json($path.'/manifest.json');

    expect($provider)->toBeFile()
        ->and(File::get($provider))->toContain('namespace Vendor\\Custom\\Providers\\Filament;')
        ->and($manifest['providers'])->toBe(['Vendor\\Custom\\Providers\\Filament\\AdminPanelProvider']);

    $this->artisan('addon:setup-filament', ['module' => 'AppDemo'])
        ->expectsOutputToContain('Refusing to overwrite')
        ->assertFailed();

    expect(File::json($path.'/manifest.json')['providers'])->toBe(['Vendor\\Custom\\Providers\\Filament\\AdminPanelProvider']);

    app(AddonDiscoveryService::class)->rebuildCache();
    app(AddonAutoLoader::class)->register(app());

    expect(app()->getProvider('Vendor\\Custom\\Providers\\Filament\\AdminPanelProvider'))->not->toBeNull();
});

it('creates a minimal app-layout addon that can autoload and boot its provider', function (): void {
    $this->artisan('addon:make', ['name' => 'Flight Tools'])
        ->expectsOutputToContain('Admin > Add-ons')
        ->assertSuccessful();

    $path = $this->scaffoldRoot.'/flight-tools';
    $manifest = app(ManifestParser::class)->parse($path);

    expect($manifest)->not->toBeNull()
        ->and($manifest->layout)->toBe('app')
        ->and($manifest->alias)->toBe('flight-tools')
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
    $this->artisan('addon:make', ['name' => 'Safe Addon'])->assertSuccessful();
    $provider = $this->scaffoldRoot.'/safe-addon/app/Providers/SafeAddonServiceProvider.php';
    File::put($provider, 'keep me');

    $this->artisan('addon:make', ['name' => 'Safe Addon'])->assertFailed();
    $this->artisan('addon:make', ['name' => '../outside'])->assertFailed();

    expect(File::get($provider))->toBe('keep me')
        ->and(dirname($this->scaffoldRoot).'/outside')->not->toBeDirectory();
});

it('generates every addon class in an app layout and refuses reruns', function (): void {
    $path = scaffoldAddon($this->scaffoldRoot, 'GeneratorsApp', 'Vendor\\GeneratorsApp', 'app/');

    $this->artisan('addon:setup-filament', ['module' => 'GeneratorsApp'])->assertSuccessful();
    $this->artisan('addon:make-hook', [
        'addon' => 'GeneratorsApp',
        'name'  => 'ShowDetails',
        'hook'  => SlotPirepDetail::class,
    ])->assertSuccessful();
    $this->artisan('addon:make-filter', [
        'addon'  => 'GeneratorsApp',
        'name'   => 'ChangeTabs',
        'filter' => FilterPirepDetailTabs::class,
    ])->assertSuccessful();
    $this->artisan('addon:make-listener', [
        'addon' => 'GeneratorsApp',
        'name'  => 'AddonInstalledListener',
        'event' => AddonInstalled::class,
    ])->assertSuccessful();
    $this->artisan('addon:make-settings', [
        'addon' => 'GeneratorsApp',
        'name'  => 'GeneralSettings',
    ])->expectsOutputToContain('registerSettings()')->assertSuccessful();
    $this->artisan('addon:make-policy', [
        'addon' => 'GeneratorsApp',
        'name'  => 'UserPolicy',
        'model' => User::class,
    ])->assertSuccessful();

    expect($path.'/app/Hooks/ShowDetails.php')->toBeFile()
        ->and(File::get($path.'/app/Hooks/ShowDetails.php'))->toContain('namespace Vendor\\GeneratorsApp\\Hooks;')
        ->and(File::get($path.'/app/Hooks/ShowDetails.php'))->toContain('use App\\Hooks\\Slots\\SlotPirepDetail as Target;')
        ->and($path.'/app/Hooks/ChangeTabs.php')->toBeFile()
        ->and(File::get($path.'/app/Hooks/ChangeTabs.php'))->toContain('use App\\Hooks\\Filters\\FilterPirepDetailTabs as Target;')
        ->and($path.'/app/Listeners/AddonInstalledListener.php')->toBeFile()
        ->and(File::get($path.'/app/Listeners/AddonInstalledListener.php'))->toContain('use App\\Events\\AddonInstalled as Target;')
        ->and($path.'/app/Settings/GeneralSettings.php')->toBeFile()
        ->and($path.'/app/Policies/UserPolicy.php')->toBeFile()
        ->and(File::get($path.'/app/Policies/UserPolicy.php'))->toContain('use App\\Models\\User as Target;');

    app(AddonDiscoveryService::class)->rebuildCache();
    $cached = app(BootCache::class)->enabled()->firstWhere(fn ($entry): bool => $entry->namespace === 'Vendor\\GeneratorsApp');
    app(AddonAutoLoader::class)->register(app());

    expect($cached)->not->toBeNull()
        ->and($cached->discovered['hooks'])->toContain(
            'Vendor\\GeneratorsApp\\Hooks\\ChangeTabs',
            'Vendor\\GeneratorsApp\\Hooks\\ShowDetails',
        )
        ->and($cached->discovered['listeners'])->toContain('Vendor\\GeneratorsApp\\Listeners\\AddonInstalledListener')
        ->and($cached->discovered['policies'])->toContain('Vendor\\GeneratorsApp\\Policies\\UserPolicy')
        ->and(class_exists('Vendor\\GeneratorsApp\\Hooks\\ShowDetails'))->toBeTrue()
        ->and(class_exists('Vendor\\GeneratorsApp\\Hooks\\ChangeTabs'))->toBeTrue()
        ->and(class_exists('Vendor\\GeneratorsApp\\Listeners\\AddonInstalledListener'))->toBeTrue()
        ->and(class_exists('Vendor\\GeneratorsApp\\Settings\\GeneralSettings'))->toBeTrue()
        ->and(class_exists('Vendor\\GeneratorsApp\\Policies\\UserPolicy'))->toBeTrue()
        ->and(app()->getProvider('Vendor\\GeneratorsApp\\Providers\\Filament\\AdminPanelProvider'))->not->toBeNull();

    foreach ([
        ['addon:make-hook', ['addon' => 'GeneratorsApp', 'name' => 'ShowDetails', 'hook' => SlotPirepDetail::class]],
        ['addon:make-filter', ['addon' => 'GeneratorsApp', 'name' => 'ChangeTabs', 'filter' => FilterPirepDetailTabs::class]],
        ['addon:make-listener', ['addon' => 'GeneratorsApp', 'name' => 'AddonInstalledListener', 'event' => AddonInstalled::class]],
        ['addon:make-settings', ['addon' => 'GeneratorsApp', 'name' => 'GeneralSettings']],
        ['addon:make-policy', ['addon' => 'GeneratorsApp', 'name' => 'UserPolicy', 'model' => User::class]],
    ] as [$command, $arguments]) {
        $this->artisan($command, $arguments)
            ->expectsOutputToContain('Refusing to overwrite')
            ->assertFailed();
    }

    $this->artisan('addon:make-settings', [
        'addon' => 'GeneratorsApp',
        'name'  => '../Outside',
    ])->assertFailed();
});

it('preserves a root Composer layout and custom namespace for generated code', function (): void {
    $path = scaffoldAddon($this->scaffoldRoot, 'GeneratorsRoot', 'Vendor\\GeneratorsRoot', '.');

    $this->artisan('addon:setup-filament', ['module' => 'GeneratorsRoot'])->assertSuccessful();
    $this->artisan('addon:make-listener', [
        'addon' => 'GeneratorsRoot',
        'name'  => 'InstalledListener',
        'event' => AddonInstalled::class,
    ])->assertSuccessful();
    $this->artisan('addon:make-policy', [
        'addon' => 'GeneratorsRoot',
        'name'  => 'GeneratedUserPolicy',
        'model' => User::class,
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
    scaffoldAddon($this->scaffoldRoot, 'WrongTargets', 'Vendor\\WrongTargets', 'app/');

    $this->artisan('addon:make-hook', [
        'addon' => 'WrongTargets',
        'name'  => 'WrongHook',
        'hook'  => User::class,
    ])->assertFailed();
    $this->artisan('addon:make-policy', [
        'addon' => 'WrongTargets',
        'name'  => 'WrongPolicy',
        'model' => AddonInstalled::class,
    ])->assertFailed();
});
