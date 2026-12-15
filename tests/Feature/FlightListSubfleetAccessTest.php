<?php

declare(strict_types=1);

use App\Models\Aircraft;
use App\Models\Flight;
use App\Models\Rank;
use App\Models\Subfleet;
use App\Models\User;

test('flight lists only show the subfleets the pilot can fly', function (string $query): void {
    updateSetting('operations.restrict_aircraft_to_rank', true);
    updateSetting('operations.restrict_aircraft_to_typerating', false);
    updateSetting('operations.only_flights_from_current', false);

    $allowed = Subfleet::factory()->has(Aircraft::factory()->count(2))->create();
    $forbidden = Subfleet::factory()->has(Aircraft::factory()->count(2))->create();

    $rank = Rank::factory()->create();
    $rank->subfleets()->attach($allowed);

    $flight = Flight::factory()->create();
    $flight->subfleets()->attach([$allowed->id, $forbidden->id]);

    apiAs(User::factory()->create(['rank_id' => $rank->id]));

    $this->get('/api/flights/search'.$query)
        ->assertOk()
        ->assertJsonCount(1, 'data.0.subfleets')
        ->assertJsonPath('data.0.subfleets.0.id', $allowed->id)
        ->assertJsonCount(2, 'data.0.subfleets.0.aircraft');
})->with([
    'default'        => '',
    'with subfleets' => '?with=subfleets',
    'with fares'     => '?with=fares',
    'empty with'     => '?with=',
]);
