<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;

/**
 * The admin page editor shows a raw key when a string is missing, so every
 * filament.page_section_editor.* key the feature refers to has to exist in en.
 *
 * The keys are read out of the source rather than listed here: a list would go
 * stale the moment someone adds a message and a static check would still pass.
 */
it('resolves every section editor translation key the code refers to', function (): void {
    $sources = [
        ...File::allFiles(app_path()),
        ...File::allFiles(resource_path('views')),
        ...File::allFiles(base_path('modules/phpvms-airside-theme/resources/views')),
    ];

    $keys = collect($sources)
        ->filter(fn (SplFileInfo $file): bool => $file->getExtension() === 'php')
        ->flatMap(function (SplFileInfo $file): array {
            preg_match_all(
                '/filament\.page_section_editor\.[a-z0-9_]+/',
                (string) file_get_contents($file->getPathname()),
                $matches,
            );

            return $matches[0];
        })
        ->unique()
        ->sort()
        ->values();

    expect($keys)->not->toBeEmpty();

    $unresolved = $keys
        ->filter(fn (string $key): bool => __($key) === $key)
        ->values()
        ->all();

    expect($unresolved)->toBe([], 'Missing English strings: '.implode(', ', $unresolved))
        ->and($keys->every(fn (string $key): bool => __($key) !== $key))->toBeTrue();
});
