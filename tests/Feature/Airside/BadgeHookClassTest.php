<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Blade;

require_once __DIR__.'/Support.php';

beforeEach(function (): void {
    useAirside();
    $this->withoutVite();
});

// The hero badge styles select on vms-badge, which airside adds to every badge's wrapper.
it('adds the vms-badge hook to a stock badge and keeps its colours', function (): void {
    $html = Blade::render('<x-ts-badge color="black" light round>X</x-ts-badge>');

    expect($html)->toMatch('/<span class="[^"]*\bvms-badge\b[^"]*"/')
        ->toContain('bg-black/10')
        ->toContain('text-black/60');
});
