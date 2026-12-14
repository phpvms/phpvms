<?php

declare(strict_types=1);

use App\Models\Airline;
use App\Models\Airport;
use App\Models\Bid;
use App\Models\Flight;
use App\Models\Pirep;
use App\Models\User;
use Illuminate\Support\Facades\DB;

// The Flight and PIREP resources read each row's airports for the ICAO; the
// lists eager load them, so the airport queries do not grow with the rows.
beforeEach(function (): void {
    updateSetting('operations.restrict_aircraft_to_rank', false);
    updateSetting('operations.restrict_aircraft_to_typerating', false);

    $this->airline = Airline::factory()->create();
    $this->user = User::factory()->create(['airline_id' => $this->airline->id]);
    apiAs($this->user);

    $this->rows = collect(range(1, 4))->map(fn (int $i): array => [
        'dpt_airport_id' => Airport::factory()->create(['id' => 'dptCatalog'.$i, 'icao' => 'VHH'.$i])->id,
        'arr_airport_id' => Airport::factory()->create(['id' => 'arrCatalog'.$i, 'icao' => 'WSS'.$i])->id,
        'alt_airport_id' => Airport::factory()->create(['id' => 'altCatalog'.$i, 'icao' => 'WMK'.$i])->id,
    ])->all();
});

function airportQueryCount(callable $request): int
{
    app()->forgetScopedInstances();
    DB::connection()->flushQueryLog();
    DB::connection()->enableQueryLog();
    $request();
    $queries = DB::connection()->getQueryLog();
    DB::connection()->disableQueryLog();

    return collect($queries)
        ->filter(fn (array $q): bool => (bool) preg_match('/from [`"]?airports[`"]?/i', $q['query']))
        ->count();
}

it('loads the flight search airports once per relation', function (): void {
    foreach ($this->rows as $row) {
        Flight::factory()->create(['airline_id' => $this->airline->id] + $row);
    }

    $count = airportQueryCount(fn () => $this->get('/api/flights/search')
        ->assertOk()
        ->assertJsonCount(4, 'data')
        ->assertJsonPath('data.0.alt_airport_id', fn ($icao): bool => str_starts_with((string) $icao, 'WMK')));

    expect($count)->toBeLessThanOrEqual(3);
});

it('loads the bid flight airports once per relation', function (): void {
    foreach ($this->rows as $row) {
        $flight = Flight::factory()->create(['airline_id' => $this->airline->id] + $row);
        Bid::create(['user_id' => $this->user->id, 'flight_id' => $flight->id]);
    }

    $count = airportQueryCount(fn () => $this->get('/api/user/bids')
        ->assertOk()
        ->assertJsonCount(4, 'data')
        ->assertJsonPath('data.0.flight.dpt_airport_id', fn ($icao): bool => str_starts_with((string) $icao, 'VHH')));

    expect($count)->toBeLessThanOrEqual(3);
});

it('loads the user PIREP airports once per relation', function (): void {
    foreach ($this->rows as $row) {
        Pirep::factory()->create(['user_id' => $this->user->id, 'airline_id' => $this->airline->id] + $row);
    }

    $count = airportQueryCount(fn () => $this->get('/api/user/pireps')
        ->assertOk()
        ->assertJsonCount(4, 'data')
        ->assertJsonPath('data.0.alt_airport_id', fn ($icao): bool => str_starts_with((string) $icao, 'WMK')));

    expect($count)->toBeLessThanOrEqual(3);
});
