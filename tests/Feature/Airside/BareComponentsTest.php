<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Blade;

require_once __DIR__.'/Support.php';

/**
 * The airside.pill and airside.bare scopes leave styling to the vms-* hooks.
 */
beforeEach(function (): void {
    useAirside();
    $this->withoutVite();
});

it('renders a pill badge with only the caller classes', function (): void {
    $html = Blade::render('<x-ts-badge scope="airside.pill" color="none" class="vms-flight-pill px-2" data-field="phase">X</x-ts-badge>');

    expect($html)->toMatch('/<span class="vms-flight-pill px-2" data-field="phase">\s*X\s*<\/span>/');
});

it('renders a bare button with only the caller classes and attributes', function (): void {
    $html = Blade::render('<x-ts-button scope="airside.bare" color="none" flat type="button" class="vms-live-filter" aria-pressed="true">All</x-ts-button>');

    expect($html)->toMatch('/<button\s+role="button"\s+class="vms-live-filter" aria-pressed="true" type="button"\s*>\s*All\s*<\/button>/');
});
