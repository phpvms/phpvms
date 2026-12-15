<?php

declare(strict_types=1);

use App\Models\Airport;

require_once __DIR__.'/Support.php';

/**
 * The registration form after a failed submit, and its subfolder-safe airport search.
 */
beforeEach(function (): void {
    useAirside();
    $this->withoutVite();
});

it('seeds the airport search with the old home airport and the generated endpoint', function (): void {
    $airport = Airport::factory()->create();

    $html = $this->withSession(['_old_input' => ['home_airport_id' => $airport->id]])
        ->get('/register')
        ->assertOk()
        ->getContent();

    $expected = sprintf(
        'airsideAirportSearch(%s, %s, %s, %s)',
        e(Js::from(url('api/airports/search'))),
        e(Js::from(false)),
        e(Js::from($airport->id)),
        e(Js::from($airport->description)),
    );

    expect($html)->toContain($expected);
});

it('keeps the email opt-in checked after a failed submit', function (): void {
    $html = $this->withSession(['_old_input' => ['opt_in' => '1']])
        ->get('/register')
        ->assertOk()
        ->getContent();

    expect($html)->toMatch('/<input[^>]*name="opt_in"[^>]*value="1"[^>]*checked/s');
});
