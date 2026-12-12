<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\File;

beforeEach(function (): void {
    // Manifest lives under storage/app/public/ext/{lower-name}/build, where the
    // addon's public/ dir is symlinked by AddonAssetLinker, served through public/storage.
    $this->root = sys_get_temp_dir().'/addon-vite-'.uniqid();
    File::ensureDirectoryExists($this->root.'/public');
    File::ensureDirectoryExists($this->root.'/storage');
    symlink($this->root.'/storage', $this->root.'/public/storage');
    app()->usePublicPath($this->root.'/public');
    Config::set('filesystems.links', [$this->root.'/public/storage' => $this->root.'/storage']);
    Config::set('addons.paths.assets', $this->root.'/storage/ext');

    $this->buildDir = $this->root.'/storage/ext/samplevite/build';
    File::ensureDirectoryExists($this->buildDir.'/assets');
    File::put($this->buildDir.'/manifest.json', json_encode([
        'resources/js/app.js' => [
            'file'    => 'assets/app-abc123.js',
            'src'     => 'resources/js/app.js',
            'isEntry' => true,
        ],
    ]));
});

afterEach(function (): void {
    File::deleteDirectory($this->root);
});

it('addon_vite() renders tags from the addon manifest at the lower-cased path', function (): void {
    $html = addon_vite('SampleVite', 'resources/js/app.js')->toHtml();

    expect($html)
        ->toContain('/storage/ext/samplevite/build/assets/app-abc123.js')
        ->toContain('<script');
});

it('addon_vite() accepts multiple entry points', function (): void {
    $html = addon_vite('SampleVite', ['resources/js/app.js'])->toHtml();

    expect($html)->toContain('/storage/ext/samplevite/build/assets/app-abc123.js');
});
