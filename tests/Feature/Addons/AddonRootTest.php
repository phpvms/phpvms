<?php

declare(strict_types=1);

use App\Exceptions\AddonInstallException;
use App\Features\Addons\AddonDeleteOutcome;
use App\Features\Addons\AddonRegistry;
use App\Features\Addons\Services\AddonDiscoveryService;
use App\Features\Addons\Sources\ZipSource;
use App\Features\Addons\Support\AddonRoots;
use App\Features\Addons\Support\BundledAddonLinker;
use App\Models\Addon;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

/**
 * The addon root: `addons.paths.root` is where the addon manager installs.
 * Bundled addons live in `addons.paths.bundled` and are copied into the
 * root. Discovery scans both, skipping the bundled names in the bundled source.
 *
 * Both are pointed at temp directories here. tests/Pest.php already redirects
 * the root away from the working copy for every test; this suite additionally
 * takes over the bundled source so it can model bundled addons.
 */
beforeEach(function (): void {
    Addon::query()->delete();

    $this->work = sys_get_temp_dir().'/addon-roots-'.uniqid('', true);
    $this->bundled = $this->work.'/bundled';
    $this->root = $this->work.'/addons';

    File::ensureDirectoryExists($this->bundled);
    File::ensureDirectoryExists($this->root);

    // Discovery stores realpath()-resolved paths, and on macOS the system temp
    // dir is itself a symlink (/var/folders -> /private/var/folders), so the
    // resolved form is what path assertions below have to compare against.
    $this->rootReal = realpath($this->root);

    Config::set('addons.paths.root', $this->root);
    Config::set('addons.paths.bundled', $this->bundled);
    Config::set('addons.bundled', []);
});

afterEach(function (): void {
    File::deleteDirectory($this->work);
});

/**
 * Drop a valid addon directory on disk under $root. No DB row — discovery is
 * what these tests are measuring.
 */
function placeAddonInRoot(string $root, string $name, ?string $registryId = null, ?string $version = null): string
{
    $dir = $root.'/'.strtolower($name);
    File::ensureDirectoryExists($dir);

    $manifest = [
        'name'        => $name,
        'registry_id' => $registryId ?? 'acme/'.strtolower($name),
        'providers'   => [],
    ];

    // Omitted entirely when null, so the unversioned cases exercise a manifest
    // with no `version` key rather than one holding an empty string.
    if ($version !== null) {
        $manifest['version'] = $version;
    }

    File::put($dir.'/manifest.json', json_encode(addonManifest($manifest)));
    File::put($dir.'/composer.json', json_encode([
        'autoload' => ['psr-4' => ['Modules\\'.$name.'\\' => 'app/']],
    ]));

    return $dir;
}

/**
 * A zip source for an addon named $name, as the registry would serve it.
 */
function addonZip(string $workDir, string $name, string $registryId, ?string $version = null): string
{
    $path = $workDir.'/'.strtolower($name).'-'.($version ?? 'none').'.zip';

    $zip = new ZipArchive();
    $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    $zip->addFromString('manifest.json', json_encode(addonManifest(array_filter([
        'name'        => $name,
        'registry_id' => $registryId,
        'version'     => $version,
        'providers'   => [],
    ], static fn (string|array|null $value): bool => $value !== null))));
    $zip->addFromString('composer.json', json_encode([
        'autoload' => ['psr-4' => ['Modules\\'.$name.'\\' => '']],
    ]));
    $zip->close();

    return $path;
}

/**
 * Ship $name as a bundled addon: its files in the bundled source, linked into
 * the root the way the release links them. Returns the bundled directory.
 */
function placeBundledAddon(string $name, string $registryId, string $version): string
{
    Config::set('addons.bundled', [...AddonRoots::bundled(), strtolower($name)]);
    $dir = placeAddonInRoot(AddonRoots::bundledSource(), $name, $registryId, $version);
    File::ensureDirectoryExists($dir.'/resources/views');
    File::put($dir.'/resources/views/keep.blade.php', 'keep me');

    app(BundledAddonLinker::class)->link();

    return $dir;
}

// ── Discovery ───────────────────────────────────────────────────────────────

it('invalidates the boot cache when an addon appears in the root', function (): void {
    placeAddonInRoot($this->root, 'Shipped');
    $service = app(AddonDiscoveryService::class);
    $service->discoverNewAddons();
    $service->rebuildCache();

    expect($service->primeIfNeeded())->toBeFalse();

    placeAddonInRoot($this->root, 'Added');

    expect($service->primeIfNeeded())->toBeTrue();
});

it('discovers an addon in modules/, and a bundled one only from its copy in the root', function (): void {
    $handPlaced = placeAddonInRoot($this->bundled, 'HandPlaced');
    placeBundledAddon('Shipped', 'acme/shipped', '1.0.0');
    Log::spy();

    app(AddonDiscoveryService::class)->discoverNewAddons();

    Log::shouldNotHaveReceived('warning', [Mockery::on(fn (string $message): bool => str_contains($message, 'twice'))]);
    expect(Addon::query()->where('registry_id', 'acme/handplaced')->value('path'))->toBe(realpath($handPlaced))
        ->and(Addon::query()->where('registry_id', 'acme/shipped')->count())->toBe(1)
        ->and(Addon::query()->where('registry_id', 'acme/shipped')->value('path'))->toBe($this->rootReal.'/shipped')
        ->and(is_link($this->root.'/shipped'))->toBeFalse();
});

it('loads the copy in the root when modules/ has the same addon', function (): void {
    placeAddonInRoot($this->bundled, 'Twin', 'acme/twin', '1.0.0');
    $installed = placeAddonInRoot($this->root, 'Twin', 'acme/twin', '1.1.0');
    Log::spy();

    app(AddonDiscoveryService::class)->discoverNewAddons();

    Log::shouldNotHaveReceived('warning', [Mockery::on(fn (string $message): bool => str_contains($message, 'twice'))]);
    expect(Addon::query()->where('registry_id', 'acme/twin')->sole()->path)->toBe(realpath($installed));
});
it('does not re-enable an addon the operator disabled', function (): void {
    // Reconciling an existing row must not touch `enabled` (D-12).
    placeAddonInRoot($this->root, 'Twin', 'acme/twin', '1.0.0');
    app(AddonDiscoveryService::class)->discoverNewAddons();
    Addon::query()->where('registry_id', 'acme/twin')->update(['enabled' => false]);

    placeAddonInRoot($this->root, 'Twin', 'acme/twin', '1.1.0');
    app(AddonDiscoveryService::class)->discoverNewAddons();

    expect(Addon::query()->where('registry_id', 'acme/twin')->value('enabled'))->toBeFalsy();
});

// ── Install ─────────────────────────────────────────────────────────────────

it('install() rejects an addon whose registry_id already has a row', function (): void {
    // Placed under a directory name that does NOT match the safeName install()
    // would pick ('acme-demo') — as a bundled link is named after its modules/
    // directory. A directory-name comparison would miss this; registry_id
    // catches it.
    placeAddonInRoot($this->root, 'Demo', 'acme/demo');
    app(AddonDiscoveryService::class)->discoverNewAddons();

    $zip = addonZip($this->work, 'Demo', 'acme/demo');

    expect(fn () => app(AddonRegistry::class)->install(new ZipSource($zip)))
        ->toThrow(AddonInstallException::class);

    expect(File::isDirectory($this->root.'/acme-demo'))->toBeFalse();
});

// ── Update ──────────────────────────────────────────────────────────────────

it('updates the root copy of a bundled addon and leaves modules/ alone', function (): void {
    $source = placeBundledAddon('Shipped', 'acme/shipped', '1.0.0');
    app(AddonDiscoveryService::class)->discoverNewAddons();

    app(AddonRegistry::class)->update('Shipped', new ZipSource(addonZip($this->work, 'Shipped', 'acme/shipped', '1.1.0')));

    $addon = Addon::query()->where('registry_id', 'acme/shipped')->first();

    expect(json_decode(File::get($this->root.'/shipped/manifest.json'), true)['version'])->toBe('1.1.0')
        ->and(File::exists($this->root.'/shipped/resources/views/keep.blade.php'))->toBeFalse()
        ->and(json_decode(File::get($source.'/manifest.json'), true)['version'])->toBe('1.0.0')
        ->and(File::exists($source.'/resources/views/keep.blade.php'))->toBeTrue()
        ->and($addon->version)->toBe('1.1.0')
        ->and($addon->isBundled())->toBeTrue()
        // No backup left behind next to the root copy.
        ->and(array_values(array_filter(scandir($this->root), fn (string $f): bool => str_starts_with($f, '.shipped'))))->toBe([]);
});

// ── Delete ──────────────────────────────────────────────────────────────────

it('delete() and disable() refuse a bundled addon whose row lost its flag', function (): void {
    $source = placeBundledAddon('Shipped', 'acme/shipped', '1.0.0');
    app(AddonDiscoveryService::class)->discoverNewAddons();
    Addon::query()->where('registry_id', 'acme/shipped')->update(['enabled' => true, 'bundled' => false]);

    expect(fn () => app(AddonRegistry::class)->delete('Shipped'))->toThrow(RuntimeException::class, 'cannot be deleted')
        ->and(fn () => app(AddonRegistry::class)->disable('Shipped'))->toThrow(RuntimeException::class, 'cannot be disabled');

    $addon = Addon::query()->where('registry_id', 'acme/shipped')->first();

    expect($addon)->not->toBeNull()
        ->and($addon->enabled)->toBeTrue()
        ->and(File::isDirectory($this->root.'/shipped'))->toBeTrue()
        ->and(File::exists($source.'/manifest.json'))->toBeTrue();
});

it('delete() removes the files of an addon in the root', function (): void {
    $dir = placeAddonInRoot($this->root, 'Added', 'acme/added');
    app(AddonDiscoveryService::class)->discoverNewAddons();

    app(AddonRegistry::class)->delete('Added');

    expect(Addon::query()->where('registry_id', 'acme/added')->exists())->toBeFalse()
        ->and(File::isDirectory($dir))->toBeFalse();
});

it('a deleted addon does not come back on the next scan', function (): void {
    placeAddonInRoot($this->root, 'Added', 'acme/added');
    app(AddonDiscoveryService::class)->discoverNewAddons();

    app(AddonRegistry::class)->delete('Added');
    app(AddonDiscoveryService::class)->discoverNewAddons();

    // Without the file removal, discoverNewAddons() finds the untouched
    // manifest and re-adds a row — the addon silently reappears.
    expect(Addon::query()->where('registry_id', 'acme/added')->exists())->toBeFalse();
});

it('delete() leaves files alone when the stored path is outside the root', function (): void {
    // A hand-edited or legacy row must not be able to aim the recursive delete
    // somewhere else.
    $outside = $this->work.'/elsewhere';
    File::ensureDirectoryExists($outside);
    File::put($outside.'/keep.txt', 'keep me');

    Addon::factory()->create([
        'name'        => 'Stray',
        'registry_id' => 'acme/stray',
        'path'        => $outside,
    ]);

    app(AddonRegistry::class)->delete('Stray');

    expect(Addon::query()->where('registry_id', 'acme/stray')->exists())->toBeFalse()
        ->and(File::exists($outside.'/keep.txt'))->toBeTrue();
});

it('delete() disables a symlinked dev checkout and keeps its files', function (): void {
    // The standard local dev workflow: a link in the root to an external
    // checkout. Discovery resolves the link and stores the TARGET, which lies
    // outside the root, so delete() must not try to remove files it has no
    // business touching.
    $target = $this->work.'/external-checkout';
    File::ensureDirectoryExists($target);
    File::put($target.'/manifest.json', json_encode(addonManifest([
        'name'        => 'Linked',
        'registry_id' => 'acme/linked',
        'version'     => '1.0.0',
        'providers'   => [],
    ])));
    File::put($target.'/composer.json', json_encode([
        'autoload' => ['psr-4' => ['Modules\\Linked\\' => 'app/']],
    ]));

    symlink($target, $this->root.'/phpvms-linked');

    app(AddonDiscoveryService::class)->discoverNewAddons();

    $stored = Addon::query()->where('registry_id', 'acme/linked')->value('path');
    expect($stored)->not->toStartWith($this->rootReal);

    $outcome = app(AddonRegistry::class)->delete('Linked');

    expect($outcome)->toBe(AddonDeleteOutcome::Disabled)
        ->and(Addon::query()->where('registry_id', 'acme/linked')->value('enabled'))->toBeFalsy()
        ->and(File::exists($target.'/manifest.json'))->toBeTrue();
});
