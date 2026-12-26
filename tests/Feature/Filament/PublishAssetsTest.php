<?php

declare(strict_types=1);

use Filament\Support\Assets\AlpineComponent;
use Filament\Support\Facades\FilamentAsset;
use Illuminate\Support\Facades\File;

/**
 * composer install runs filament:assets, on a fresh checkout before
 * `pnpm run build` has created resources/js/dist.
 */
beforeEach(function (): void {
    $this->root = sys_get_temp_dir().'/publish-assets-'.uniqid('', true);
    $this->dist = $this->root.'/dist';
    app()->usePublicPath($this->root.'/public');

    // The panel's own components, read from a build folder that does not exist yet.
    FilamentAsset::register(collect(FilamentAsset::getAlpineComponents(['app']))
        ->map(fn (AlpineComponent $component): AlpineComponent => $component::make(
            $component->getId(),
            "{$this->dist}/{$component->getId()}.js",
        ))
        ->all());
});

afterEach(function (): void {
    File::deleteDirectory($this->root);
});

it('publishes the package assets when the frontend is not built', function (): void {
    $this->artisan('filament:assets')->assertSuccessful();

    expect(File::get(public_path('js/filament/support/support.js')))
        ->toBe(File::get(base_path('vendor/filament/support/dist/index.js')))
        ->and(File::exists(public_path('css/filament/filament/app.css')))->toBeTrue()
        ->and(FilamentAsset::getAlpineComponentSrc('infinite-select'))->toContain('js/app/components/infinite-select.js');
});

it('publishes the components once the frontend is built', function (): void {
    $components = collect(FilamentAsset::getAlpineComponents(['app']))->map->getId()->unique();

    File::ensureDirectoryExists($this->dist);
    foreach ($components as $id) {
        File::put("{$this->dist}/{$id}.js", "built {$id}");
    }

    $this->artisan('filament:assets')->assertSuccessful();

    expect($components)->not->toBeEmpty();

    foreach ($components as $id) {
        expect(File::get(public_path("js/app/components/{$id}.js")))->toBe("built {$id}");
    }
});

// An unbuilt component is skipped without an error, so catch one that bin/build.js never builds.
it('registers only components the frontend build creates', function (): void {
    $missing = collect(FilamentAsset::getAlpineComponents(['app']))
        ->map(fn (AlpineComponent $component): string => (string) $component->getPath())
        ->filter(fn (string $path): bool => str_starts_with($path, resource_path()) && !is_file($path));

    expect($missing->all())->toBe([]);
})->skip(fn (): bool => !is_dir(base_path('resources/js/dist')), 'Run `pnpm run build` first.');
