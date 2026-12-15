<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Blade;

require_once __DIR__.'/Support.php';

/**
 * Pills and bare buttons are stock TallStackUI components; the vms-* hook
 * classes ride along as extra classes and TallStackUI's colours stay.
 */
beforeEach(function (): void {
    useAirside();
    $this->withoutVite();
});

it('keeps the hook class and attributes on a stock badge', function (): void {
    $html = Blade::render('<x-ts-badge color="secondary" light round data-field="phase" class="vms-live-phase">X</x-ts-badge>');

    expect($html)->toMatch('/<span class="[^"]*\bvms-live-phase\b[^"]*" data-field="phase"/')
        ->toContain('bg-secondary-')
        ->toContain('rounded-full');
});

it('keeps the hook class and attributes on a stock flat button', function (): void {
    $html = Blade::render('<x-ts-button color="secondary" flat round xs type="button" class="vms-live-filter" aria-pressed="true" data-live-filter="all">All</x-ts-button>');

    expect($html)->toMatch('/<button[^>]*class="[^"]*\bvms-live-filter\b[^"]*"[^>]*aria-pressed="true"[^>]*data-live-filter="all"[^>]*type="button"/s')
        ->toContain('text-secondary-600');
});

it('colours the live map filters by their pressed state', function (): void {
    $html = $this->actingAs(useAirside())->get(route('frontend.livemap.index'))->assertOk()->getContent();

    preg_match('/<button[^>]*data-live-filter="all"[^>]*>/s', $html, $pressed);
    preg_match('/<button[^>]*data-live-filter="enroute"[^>]*>/s', $html, $idle);

    expect($pressed[0])->toContain('bg-primary-')->toContain('aria-pressed="true"')
        ->and($idle[0])->toContain('text-secondary-600')->not->toContain('bg-primary-')
        ->and($html)->toContain('data-tpl="filter-pressed"')->toContain('data-tpl="filter-idle"');
});
