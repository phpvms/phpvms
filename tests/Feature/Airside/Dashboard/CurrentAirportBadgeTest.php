<?php

declare(strict_types=1);

require_once __DIR__.'/../Support.php';

use App\Models\Airport;

it('keeps a space between the current airport label and its ICAO', function (): void {
    $pilot = useAirside();
    $this->actingAs($pilot);
    $this->withoutVite();

    Airport::factory()->create(['id' => 'KPAE', 'icao' => 'KPAE']);
    $pilot->update(['curr_airport_id' => 'KPAE', 'home_airport_id' => 'KPAE']);

    $html = (string) $this->get('/dashboard')->assertOk()->getContent();

    // TallStackUI's badge is an inline-flex container, so the space after "At"
    // between the text and the <b> collapses to nothing unless there is a gap.
    $matched = preg_match(
        '/<span[^>]*class="([^"]*)"[^>]*>\s*At\s*<b class="font-mono font-semibold">KPAE<\/b>/',
        $html,
        $matches,
    );

    expect($matched)->toBe(1)
        ->and($matches[1])->toContain('inline-flex')
        ->and($matches[1])->toContain('gap-1');
});
