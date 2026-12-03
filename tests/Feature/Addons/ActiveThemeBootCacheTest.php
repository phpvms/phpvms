<?php

declare(strict_types=1);

use App\Features\Addons\Models\AddonBootCache;
use App\Features\Addons\Services\AddonDiscoveryService;
use App\Features\Addons\Support\BootCache;
use App\Http\Middleware\SetActiveTheme;
use App\Models\Addon;
use App\Settings\GeneralSettings;
use Igaster\LaravelTheme\Facades\Theme;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Mockery\MockInterface;
use Spatie\LaravelSettings\SettingsMapper;

/**
 * The active theme is kept in the addon boot cache, so SetActiveTheme does not
 * read the settings table (or its cache store) on every request.
 */
beforeEach(function (): void {
    Addon::query()->delete();

    $this->base = sys_get_temp_dir().'/active-theme-'.uniqid('', true);
    File::ensureDirectoryExists($this->base);
    Config::set('addons.paths.root', $this->base);

    $this->cache = app(BootCache::class);
});

afterEach(function (): void {
    File::deleteDirectory($this->base);
});

it('has no theme when the boot cache is absent', function (): void {
    expect($this->cache->exists())->toBeFalse()
        ->and($this->cache->theme())->toBeNull();
});

it('records the active theme when the boot cache is rebuilt', function (): void {
    updateSetting('general.theme', 'seven');
    $this->cache->delete();

    app(AddonDiscoveryService::class)->rebuildCache();

    expect($this->cache->theme())->toBe('seven');
});

it('rewrites the cached theme when general.theme is saved', function (): void {
    app(AddonDiscoveryService::class)->rebuildCache();

    updateSetting('general.theme', 'seven');

    expect($this->cache->theme())->toBe('seven');
});

it('keeps the addon entries and fingerprints when only the theme is rewritten', function (): void {
    $entry = new AddonBootCache(
        name: 'Demo',
        alias: 'demo',
        type: 'module',
        registryId: 'acme/demo',
        namespace: 'Modules\\Demo',
        providers: ['Modules\\Demo\\Providers\\DemoServiceProvider'],
        path: $this->base.'/demo',
        autoloadPath: $this->base.'/demo/app',
    );
    $this->cache->write([$entry], 'db-fingerprint', 'disk-fingerprint', 'airside');

    $this->cache->writeTheme('seven');

    expect($this->cache->theme())->toBe('seven')
        ->and($this->cache->read())->toEqual([$entry])
        ->and($this->cache->fingerprint())->toBe('db-fingerprint')
        ->and($this->cache->diskFingerprint())->toBe('disk-fingerprint');
});

it('records the stored theme on rebuild, not the one this request loaded', function (): void {
    updateSetting('general.theme', 'airside');
    expect(app(GeneralSettings::class)->theme)->toBe('airside');

    // Another request saves a new theme while this one holds the old instance.
    DB::table('settings')
        ->where('group', 'general')
        ->where('name', 'theme')
        ->update(['payload' => json_encode('seven')]);

    app(AddonDiscoveryService::class)->rebuildCache();

    expect($this->cache->theme())->toBe('seven');
});

it('records no theme on rebuild when the settings cannot be read', function (): void {
    updateSetting('general.theme', 'seven');
    $this->partialMock(SettingsMapper::class, function (MockInterface $mapper): void {
        $mapper->shouldReceive('load')->andThrow(new RuntimeException('settings store is down'));
    });

    app(AddonDiscoveryService::class)->rebuildCache();

    expect($this->cache->exists())->toBeTrue()
        ->and($this->cache->theme())->toBeNull();
});

it('does not create the boot cache when saving the theme without one', function (): void {
    updateSetting('general.theme', 'seven');

    expect($this->cache->exists())->toBeFalse();
});

it('sets the theme from the boot cache rather than the settings', function (): void {
    updateSetting('general.theme', 'airside');
    $this->cache->write([], theme: 'seven');

    new SetActiveTheme()->handle(Request::create('/'), fn (): Response => new Response());

    expect(Theme::get())->toBe('seven');
});

it('falls back to the setting when the boot cache has no theme', function (): void {
    updateSetting('general.theme', 'seven');
    $this->cache->write([]);

    new SetActiveTheme()->handle(Request::create('/'), fn (): Response => new Response());

    expect(Theme::get())->toBe('seven');
});
