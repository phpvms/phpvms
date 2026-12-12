<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Blade;

require_once __DIR__.'/Support.php';

beforeEach(function (): void {
    useAirside();
    $this->withoutVite();
});

it('puts the caller class on the tab wrapper and the navigate listener on the tablist only', function (): void {
    $html = Blade::render('<x-ts-tab selected="a" class="vms-pirep-tabs" x-on:navigate="go()"><x-ts-tab.items tab="a">A</x-ts-tab.items></x-ts-tab>');

    expect($html)->toMatch('/<div x-data="Object\.assign\(tallstackui_tab.*?class="[^"]*\bvms-pirep-tabs\b/s')
        ->and(substr_count($html, 'x-on:navigate="go()"'))->toBe(1)
        ->and($html)->toMatch('/<ul role="tablist"[^>]*x-on:navigate="go\(\)"/s');
});
