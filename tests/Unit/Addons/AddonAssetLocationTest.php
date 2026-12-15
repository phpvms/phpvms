<?php

declare(strict_types=1);

use App\Features\Addons\Support\AddonAssetLinker;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\File;

beforeEach(function (): void {
    $this->base = sys_get_temp_dir().'/addon-location-'.uniqid();
    $this->public = $this->base.'/public';
    $this->assets = $this->base.'/storage/app/public/ext';
    File::ensureDirectoryExists($this->public);
    File::ensureDirectoryExists($this->base.'/modules/Demo/public');
    app()->usePublicPath($this->public);

    $this->linker = new AddonAssetLinker($this->assets);
});

afterEach(function (): void {
    File::deleteDirectory($this->base);
});

it('keeps a real directory when the addon has no public folder', function (): void {
    File::deleteDirectory($this->base.'/modules/Demo/public');
    File::ensureDirectoryExists($this->assets.'/demo');
    File::put($this->assets.'/demo/keep.txt', 'mine');

    $this->linker->link('Demo', $this->base.'/modules/Demo');

    expect(file_get_contents($this->assets.'/demo/keep.txt'))->toBe('mine');
});

it('removes a stale link when the addon has no public folder', function (): void {
    File::ensureDirectoryExists($this->assets);
    symlink($this->base.'/modules/Demo/public', $this->assets.'/demo');
    File::deleteDirectory($this->base.'/modules/Demo/public');

    $this->linker->link('Demo', $this->base.'/modules/Demo');

    expect(is_link($this->assets.'/demo'))->toBeFalse();
});

it('removes the old public/ext links and the emptied folder', function (): void {
    File::ensureDirectoryExists($this->public.'/ext');
    symlink($this->base.'/modules/Demo/public', $this->public.'/ext/demo');

    $this->linker->removeLegacyLinks();

    expect(file_exists($this->public.'/ext'))->toBeFalse();
});

it('leaves real files in public/ext alone', function (): void {
    File::ensureDirectoryExists($this->public.'/ext');
    File::put($this->public.'/ext/notes.txt', 'mine');
    symlink($this->base.'/modules/Demo/public', $this->public.'/ext/demo');

    $this->linker->removeLegacyLinks();

    expect(is_link($this->public.'/ext/demo'))->toBeFalse()
        ->and(file_get_contents($this->public.'/ext/notes.txt'))->toBe('mine');
});

it('derives the web base from the configured assets path', function (string $assets, string $expected): void {
    Config::set('filesystems.links', [public_path('storage') => storage_path('app/public')]);
    Config::set('addons.paths.assets', $assets);

    expect(AddonAssetLinker::webBase())->toBe($expected);
})->with([
    'default'           => [fn (): string => storage_path('app/public/ext'), 'storage/ext'],
    'custom in storage' => [fn (): string => storage_path('app/public/addon-assets'), 'storage/addon-assets'],
    'under public/'     => [fn (): string => public_path('extensions'), 'extensions'],
]);
