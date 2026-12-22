<?php

declare(strict_types=1);

use App\Exceptions\AddonInstallException;
use App\Features\Addons\AddonRegistry;
use App\Features\Addons\Services\AddonDiscoveryService;
use App\Features\Addons\Sources\ZipSource;
use App\Features\Addons\Support\BundledAddonLinker;
use App\Models\Addon;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\File;

beforeEach(function (): void {
    Addon::query()->delete();

    $this->modules = sys_get_temp_dir().'/bundled-addon-'.uniqid();
    File::ensureDirectoryExists($this->modules);
    Config::set('addons.paths.root', $this->modules);
});

afterEach(function (): void {
    File::deleteDirectory($this->modules);
    File::deleteDirectory($this->modules.'-release');
});

/**
 * Drop a valid addon on disk, optionally flagged bundled in its manifest.json.
 */
function placeBundledAddonOnDisk(string $base, string $name, bool $bundled): void
{
    $dir = $base.'/'.strtolower($name);
    File::ensureDirectoryExists($dir);
    File::put($dir.'/manifest.json', json_encode(addonManifest([
        'name'        => $name,
        'registry_id' => 'acme/'.strtolower($name),
        'providers'   => [],
        'bundled'     => $bundled,
    ])));
    File::put($dir.'/composer.json', json_encode(['autoload' => ['psr-4' => ['Modules\\'.$name.'\\' => '']]]));
}

it('discovers a bundled on-disk addon as enabled and bundled', function (): void {
    $release = $this->modules.'-release';
    placeBundledAddonOnDisk($release, 'CoreMod', bundled: false);
    Config::set('addons.paths.bundled', $release);
    Config::set('addons.bundled', ['coremod']);
    app(BundledAddonLinker::class)->link();

    app(AddonDiscoveryService::class)->discoverNewAddons();

    $addon = Addon::query()->where('name', 'CoreMod')->first();

    expect($addon)->not->toBeNull()
        ->and($addon->isEnabled())->toBeTrue()
        ->and($addon->isBundled())->toBeTrue();
});

it('ignores the bundled flag a dropped-in addon sets for itself', function (): void {
    placeBundledAddonOnDisk($this->modules, 'PlainMod', bundled: true);

    app(AddonDiscoveryService::class)->discoverNewAddons();

    $addon = Addon::query()->where('name', 'PlainMod')->first();

    expect($addon)->not->toBeNull()
        ->and($addon->isEnabled())->toBeFalse()
        ->and($addon->isBundled())->toBeFalse();
});

it('refuses to disable a bundled addon', function (): void {
    $addon = Addon::factory()->create(['name' => 'CoreMod', 'bundled' => true, 'enabled' => true]);

    expect(function () use ($addon): void {
        app(AddonRegistry::class)->disable($addon->getName());
    })->toThrow(RuntimeException::class);

    expect(Addon::query()->find($addon->id)->enabled)->toBeTrue();
});

it('refuses to delete or update a bundled addon', function (): void {
    $addon = Addon::factory()->create(['name' => 'CoreMod', 'bundled' => true]);

    expect(function () use ($addon): void {
        app(AddonRegistry::class)->delete($addon->getName());
    })->toThrow(RuntimeException::class);

    // Bundled addons update only with phpVMS releases.
    expect(fn (): Addon => app(AddonRegistry::class)->update($addon->getName(), new ZipSource('unused.zip')))
        ->toThrow(AddonInstallException::class, 'updates only with phpVMS releases');

    expect(Addon::query()->find($addon->id))->not->toBeNull();
});

it('still disables and deletes a non-bundled addon', function (): void {
    $addon = Addon::factory()->create(['name' => 'PlainMod', 'bundled' => false, 'enabled' => true]);

    app(AddonRegistry::class)->disable($addon->getName());
    expect(Addon::query()->find($addon->id)->enabled)->toBeFalse();

    app(AddonRegistry::class)->delete($addon->getName());
    expect(Addon::query()->find($addon->id))->toBeNull();
});
