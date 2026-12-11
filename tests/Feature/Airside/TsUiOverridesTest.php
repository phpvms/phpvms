<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Blade;

require_once __DIR__.'/Support.php';

/**
 * The theme's ejected TallStackUI views under views/vendor/ts-ui.
 */
beforeEach(function (): void {
    useAirside();
    $this->withoutVite();
});

it('keeps role, aria-live, data and class on the alert root', function (): void {
    $html = Blade::render('<x-ts-alert color="red" light role="alert" aria-live="assertive" data-role="filing-error" class="mt-3">Oops</x-ts-alert>');

    expect($html)->toMatch('/<div class="[^"]*\bmt-3\b[^"]*" role="alert" aria-live="assertive" data-role="filing-error"\s+x-data="tallstackui_alert/');
});

it('hides the tab select from the sm breakpoint up', function (): void {
    $html = Blade::render('<x-ts-tab selected="a"><x-ts-tab.items tab="a">A</x-ts-tab.items></x-ts-tab>');

    expect($html)->toMatch('/<div class="[^"]*\bsm:hidden\b[^"]*">\s*<div>\s*<select/');
});
