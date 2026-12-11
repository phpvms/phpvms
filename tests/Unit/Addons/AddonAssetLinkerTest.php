<?php

declare(strict_types=1);

use App\Features\Addons\Support\AddonAssetLinker;
use Illuminate\Support\Facades\File;

beforeEach(function (): void {
    $this->base = sys_get_temp_dir().'/addon-assets-'.uniqid();
    $this->addonDir = $this->base.'/modules/Demo';
    $this->publicExt = $this->base.'/public/ext';
    File::ensureDirectoryExists($this->addonDir.'/public');
    File::put($this->addonDir.'/public/app.js', 'console.log(1)');
    File::ensureDirectoryExists($this->base.'/public');

    $this->linker = new AddonAssetLinker($this->publicExt);
});

afterEach(function (): void {
    File::deleteDirectory($this->base);
});

it('link() symlinks {addon}/public to public/ext/{lower-name}', function (): void {
    $this->linker->link('Demo', $this->addonDir);

    $link = $this->publicExt.'/demo';
    expect(is_link($link))->toBeTrue()
        ->and(realpath($link))->toBe(realpath($this->addonDir.'/public'));
});

it('link() uses a relative target that survives moving the install', function (): void {
    $this->linker->link('Demo', $this->addonDir);

    expect(readlink($this->publicExt.'/demo'))->toBe('../../modules/Demo/public');

    $moved = $this->base.'-moved';
    rename($this->base, $moved);
    $this->base = $moved;

    expect(file_get_contents($moved.'/public/ext/demo/app.js'))->toBe('console.log(1)');
});

it('link() is a no-op when the addon has no public dir', function (): void {
    File::deleteDirectory($this->addonDir.'/public');

    $this->linker->link('Demo', $this->addonDir);

    expect(file_exists($this->publicExt.'/demo'))->toBeFalse();
});

it('link() is idempotent', function (): void {
    $this->linker->link('Demo', $this->addonDir);
    $this->linker->link('Demo', $this->addonDir);

    expect(is_link($this->publicExt.'/demo'))->toBeTrue();
});

it('unlink() removes the symlink', function (): void {
    $this->linker->link('Demo', $this->addonDir);
    $this->linker->unlink('Demo');

    expect(file_exists($this->publicExt.'/demo'))->toBeFalse();
});

it('segment() lower-cases the name and rejects path traversal', function (): void {
    expect(AddonAssetLinker::segment('VMSAcars'))->toBe('vmsacars')
        ->and(AddonAssetLinker::segment('Demo'))->toBe('demo');

    expect(fn (): string => AddonAssetLinker::segment('../escape'))
        ->toThrow(InvalidArgumentException::class);
});
