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

    $this->work = sys_get_temp_dir().'/bundled-copy-'.uniqid();
    $this->source = $this->work.'/modules/shipped';
    $this->copy = $this->work.'/addons/shipped';

    File::ensureDirectoryExists(dirname($this->source));

    Config::set('addons.paths.root', dirname($this->copy));
    Config::set('addons.paths.bundled', dirname($this->source));
    Config::set('addons.bundled', ['shipped']);
});

afterEach(function (): void {
    File::deleteDirectory($this->work);
});

function shippedFiles(string $version): array
{
    return [
        'manifest.json' => json_encode(addonManifest(['name' => 'Shipped', 'registry_id' => 'acme/shipped', 'version' => $version, 'providers' => []])),
        'composer.json' => json_encode(['autoload' => ['psr-4' => ['Modules\\Shipped\\' => '']]]),
    ];
}

function putShipped(string $dir, string $version): void
{
    File::ensureDirectoryExists($dir);

    foreach (shippedFiles($version) as $file => $contents) {
        File::put($dir.'/'.$file, $contents);
    }
}

function shippedVersion(string $dir): string
{
    return json_decode(File::get($dir.'/manifest.json'), true)['version'];
}

it('copies a bundled addon and replaces only an older copy', function (): void {
    putShipped($this->source, '1.1.0');
    File::ensureDirectoryExists(dirname($this->copy));
    symlink($this->source, $this->copy);
    $linker = app(BundledAddonLinker::class);

    // The link an earlier release made becomes a real copy, and modules/ stays.
    expect($linker->link())->toBe(['shipped' => BundledAddonLinker::REPLACED])
        ->and(is_link($this->copy))->toBeFalse()
        ->and(shippedVersion($this->source))->toBe('1.1.0')
        ->and($linker->link())->toBe(['shipped' => BundledAddonLinker::KEPT]);

    putShipped($this->copy, '1.2.0');
    expect($linker->link())->toBe(['shipped' => BundledAddonLinker::KEPT])
        ->and(shippedVersion($this->copy))->toBe('1.2.0');

    putShipped($this->copy, '1.0.0');
    expect($linker->link())->toBe(['shipped' => BundledAddonLinker::REPLACED])
        ->and(shippedVersion($this->copy))->toBe('1.1.0')
        ->and(array_values(array_diff(scandir(dirname($this->copy)), ['.', '..'])))->toBe(['shipped']);
});

it('updates the copy, and restores it when the update fails', function (): void {
    putShipped($this->source, '1.0.0');
    app(BundledAddonLinker::class)->link();
    app(AddonDiscoveryService::class)->discoverNewAddons();

    $zip = $this->work.'/shipped.zip';
    $archive = new ZipArchive();
    $archive->open($zip, ZipArchive::CREATE);
    foreach (shippedFiles('1.1.0') as $file => $contents) {
        $archive->addFromString($file, $contents);
    }
    $archive->close();

    expect(fn () => app(AddonRegistry::class)->update('Shipped', new ZipSource($zip), function (): void {
        throw new RuntimeException('migration blew up');
    }))->toThrow(AddonInstallException::class)
        ->and(shippedVersion($this->copy))->toBe('1.0.0');

    app(AddonRegistry::class)->update('Shipped', new ZipSource($zip));

    expect(shippedVersion($this->copy))->toBe('1.1.0')
        ->and(shippedVersion($this->source))->toBe('1.0.0')
        ->and(Addon::query()->sole()->isBundled())->toBeTrue();
});

it('links to modules/ in a local environment, and keeps a newer copy', function (): void {
    app()->detectEnvironment(fn (): string => 'demo');
    putShipped($this->source, '1.0.0');
    putShipped($this->copy, '1.0.0');
    $linker = app(BundledAddonLinker::class);

    expect($linker->link())->toBe(['shipped' => BundledAddonLinker::REPLACED])
        ->and(is_link($this->copy))->toBeTrue();

    app(AddonDiscoveryService::class)->discoverNewAddons();
    expect(Addon::query()->sole()->isBundled())->toBeTrue();

    unlink($this->copy);
    putShipped($this->copy, '1.1.0');

    expect($linker->link())->toBe(['shipped' => BundledAddonLinker::KEPT])
        ->and(is_link($this->copy))->toBeFalse()
        ->and(shippedVersion($this->source))->toBe('1.0.0');
});

it('keeps a registry update that lands while the release copy is staged', function (): void {
    putShipped($this->source, '1.1.0');
    putShipped($this->copy, '1.0.0');
    // Runs just before staging, after the first version check.
    File::partialMock()->shouldReceive('ensureDirectoryExists')->andReturnUsing(function (): void {
        file_put_contents($this->copy.'/manifest.json', shippedFiles('1.2.0')['manifest.json']);
    });

    expect(app(BundledAddonLinker::class)->link())->toBe(['shipped' => BundledAddonLinker::KEPT])
        ->and(json_decode(file_get_contents($this->copy.'/manifest.json'), true)['version'])->toBe('1.2.0');
});

it('removes what a killed run left, but not a running one', function (): void {
    putShipped($this->source, '1.0.0');
    $root = dirname($this->copy);
    File::ensureDirectoryExists($root.'/.shipped.new-1-dead');
    File::ensureDirectoryExists($root.'/.shipped.old-'.time().'-live');

    app(BundledAddonLinker::class)->link();

    expect(is_dir($root.'/.shipped.new-1-dead'))->toBeFalse()
        ->and(glob($root.'/.shipped.old-*'))->toHaveCount(1);
});

// A root autoload entry beats the copy's, so an update would not load.
it('does not map a bundled addon namespace in the root autoload', function (): void {
    $mapped = json_decode(File::get(base_path('composer.json')), true)['autoload']['psr-4'];

    expect(preg_grep('#^modules/phpvms-#', $mapped))->toBe([]);
});

it('leaves the entry to a registry update that is in progress', function (): void {
    putShipped($this->source, '1.0.0');
    File::ensureDirectoryExists(dirname($this->copy).'/.shipped.bak-'.time().'-running');

    expect(app(BundledAddonLinker::class)->link())->toBe(['shipped' => BundledAddonLinker::KEPT])
        ->and(file_exists($this->copy))->toBeFalse();
});

it('restores the backup a killed update left, then sweeps what is stale', function (): void {
    putShipped($this->source, '1.0.0');
    $root = dirname($this->copy);
    putShipped($root.'/.shipped.bak-1-killed', '1.2.0');
    $linker = app(BundledAddonLinker::class);

    expect($linker->link())->toBe(['shipped' => BundledAddonLinker::KEPT])
        ->and(shippedVersion($this->copy))->toBe('1.2.0');

    putShipped($root.'/.shipped.bak-2-older', '1.1.0');
    $linker->link();

    expect(array_values(array_diff(scandir($root), ['.', '..'])))->toBe(['shipped']);
});
