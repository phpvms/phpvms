<?php

declare(strict_types=1);

use App\Features\Addons\Support\BundledAddonLinker;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\File;

/**
 * BundledAddonLinker links each bundled addon from the bundled source into
 * the addon root. Both are temp directories here.
 */
beforeEach(function (): void {
    $this->work = sys_get_temp_dir().'/bundled-linker-'.uniqid('', true);
    $this->source = $this->work.'/modules';
    $this->root = $this->work.'/storage/app/addons';

    File::ensureDirectoryExists($this->source);

    Config::set('addons.paths.root', $this->root);
    Config::set('addons.paths.bundled', $this->source);
    Config::set('addons.bundled', ['shipped']);
});

afterEach(function (): void {
    File::deleteDirectory($this->work);
});

function linkerAddon(string $dir, string $version): void
{
    File::ensureDirectoryExists($dir);
    File::put($dir.'/manifest.json', json_encode(addonManifest([
        'name'        => 'Shipped',
        'registry_id' => 'acme/shipped',
        'version'     => $version,
        'providers'   => [],
    ])));
    File::put($dir.'/composer.json', json_encode(['autoload' => ['psr-4' => ['Modules\\Shipped\\' => 'app/']]]));
}

it('copies a missing bundled addon', function (): void {
    linkerAddon($this->source.'/shipped', '1.0.0');

    expect(app(BundledAddonLinker::class)->link())->toBe(['shipped' => BundledAddonLinker::COPIED])
        ->and(is_link($this->root.'/shipped'))->toBeFalse()
        ->and(File::exists($this->root.'/shipped/manifest.json'))->toBeTrue();
});

it('leaves a same-version copy alone', function (): void {
    linkerAddon($this->source.'/shipped', '1.0.0');
    app(BundledAddonLinker::class)->link();

    expect(app(BundledAddonLinker::class)->link())->toBe(['shipped' => BundledAddonLinker::KEPT]);
});

it('replaces a same-version copy that does not hold the files of the release', function (): void {
    linkerAddon($this->source.'/shipped', '1.0.0');
    app(BundledAddonLinker::class)->link();
    File::put($this->source.'/shipped/added.blade.php', 'new in this release');
    // Older than a view Blade compiled from the replaced copy.
    touch($this->source.'/shipped/added.blade.php', $old = time() - 86400);

    expect(app(BundledAddonLinker::class)->link())->toBe(['shipped' => BundledAddonLinker::REPLACED])
        ->and(File::get($this->root.'/shipped/added.blade.php'))->toBe('new in this release')
        ->and(filemtime($this->root.'/shipped/added.blade.php'))->toBeGreaterThan($old)
        ->and(app(BundledAddonLinker::class)->link())->toBe(['shipped' => BundledAddonLinker::KEPT]);
});

it('keeps a newer or equal copy and replaces an older one', function (string $installed, string $result): void {
    linkerAddon($this->source.'/shipped', '1.1.0');
    linkerAddon($this->root.'/shipped', $installed);

    expect(app(BundledAddonLinker::class)->link())->toBe(['shipped' => $result])
        ->and(is_link($this->root.'/shipped'))->toBeFalse()
        ->and(File::exists($this->source.'/shipped/manifest.json'))->toBeTrue()
        // The replaced copy is not left in the root for discovery to find.
        ->and(array_values(array_diff(scandir($this->root), ['.', '..'])))->toBe(['shipped']);
})->with([
    'newer version' => ['1.2.0', BundledAddonLinker::KEPT],
    'equal version' => ['1.1.0', BundledAddonLinker::KEPT],
    'older version' => ['1.0.0', BundledAddonLinker::REPLACED],
]);

it('skips a bundled addon whose files are not in the release', function (): void {
    expect(app(BundledAddonLinker::class)->link())->toBe([])
        ->and(file_exists($this->root.'/shipped'))->toBeFalse();
});

it('refuses to replace a file in the way of a link', function (): void {
    linkerAddon($this->source.'/shipped', '1.0.0');
    File::ensureDirectoryExists($this->root);
    File::put($this->root.'/shipped', 'not an addon');

    expect(fn () => app(BundledAddonLinker::class)->link())->toThrow(RuntimeException::class)
        ->and(File::get($this->root.'/shipped'))->toBe('not an addon');
});
