<?php

declare(strict_types=1);

use App\Models\Aircraft;
use App\Models\Bid;
use App\Models\Fare;
use App\Models\Flight;
use App\Models\Subfleet;
use App\Models\User;
use App\Services\FareService;

/*
 * Locks in how a flight's fleet is serialised on every endpoint that returns it.
 * ACARS clients depend on these keys, including whether `pivot` is present.
 */

const SUBFLEET_KEYS = [
    'aircraft', 'airline_id', 'cargo_capacity', 'cost_block_hour', 'cost_delay_minute', 'created_at',
    'cruise_speed', 'deleted_at', 'fares', 'fuel_capacity', 'fuel_type', 'gross_weight',
    'ground_handling_multiplier', 'hub_id', 'id', 'max_range_nm', 'name', 'route_types',
    'simbrief_type', 'type', 'updated_at',
];

const FARE_KEYS = [
    'active', 'capacity', 'code', 'cost', 'count', 'id', 'name', 'notes', 'price', 'type',
];

const AIRCRAFT_KEYS = [
    'airport_id', 'created_at', 'deleted_at', 'dow', 'fin', 'flight_time', 'fuel_onboard', 'held_by_id',
    'held_by_type', 'held_for_user_id', 'held_until', 'hex_code', 'hub_id', 'iata', 'icao', 'id',
    'ident', 'landing_time', 'mlw', 'mtow', 'name', 'registration', 'selcal', 'simbrief_type', 'state',
    'status', 'subfleet_id', 'updated_at', 'zfw',
];

/**
 * @param  array<array-key, mixed> $row
 * @return list<array-key>
 */
function sortedKeys(array $row): array
{
    $keys = array_keys($row);
    sort($keys);

    return $keys;
}

/**
 * A flight with one directly attached subfleet holding two aircraft and one
 * fare. A second subfleet of the same airline, with its own aircraft, is not
 * attached and must never be listed.
 *
 * @return array{User, Flight, Subfleet, Aircraft, Aircraft}
 */
function flightWithFleet(): array
{
    $user = User::factory()->create();
    apiAs($user);

    $subfleet = Subfleet::factory()->create(['airline_id' => $user->airline_id]);
    $aircraft = Aircraft::factory()->create(['subfleet_id' => $subfleet->id]);
    $sibling = Aircraft::factory()->create(['subfleet_id' => $subfleet->id]);
    app(FareService::class)->setForSubfleet($subfleet, Fare::factory()->create());

    $flight = Flight::factory()->create(['airline_id' => $user->airline_id]);
    $flight->subfleets()->attach($subfleet->id);

    $unattached = Subfleet::factory()->create(['airline_id' => $user->airline_id]);
    Aircraft::factory()->create(['subfleet_id' => $unattached->id]);

    return [$user, $flight, $subfleet, $aircraft, $sibling];
}

/**
 * @param list<array<string, mixed>> $subfleets
 * @param list<Aircraft>             $aircraft    the aircraft listed, and no others
 * @param bool                       $pivot       whether the subfleet carries the flight pivot
 * @param bool                       $aircraftBid whether the aircraft carries its `bid`
 */
function expectFleetShape(array $subfleets, Flight $flight, Subfleet $subfleet, array $aircraft, bool $pivot, bool $aircraftBid): void
{
    $subfleetKeys = $pivot ? [...SUBFLEET_KEYS, 'pivot'] : SUBFLEET_KEYS;
    $aircraftKeys = $aircraftBid ? [...AIRCRAFT_KEYS, 'bid'] : AIRCRAFT_KEYS;
    sort($subfleetKeys);
    sort($aircraftKeys);

    expect($subfleets)->toHaveCount(1)
        ->and($subfleets[0]['id'])->toBe($subfleet->id)
        ->and(sortedKeys($subfleets[0]))->toBe($subfleetKeys)
        ->and(array_column($subfleets[0]['aircraft'], 'id'))->toEqualCanonicalizing(array_column($aircraft, 'id'))
        ->and($subfleets[0]['fares'])->toHaveCount(1)
        ->and(sortedKeys($subfleets[0]['fares'][0]))->toBe(FARE_KEYS);

    foreach ($subfleets[0]['aircraft'] as $row) {
        expect(sortedKeys($row))->toBe($aircraftKeys);
    }

    if ($pivot) {
        expect($subfleets[0]['pivot'])->toBe(['flight_id' => $flight->id, 'subfleet_id' => $subfleet->id]);
    }
}

test('flight list subfleets carry the flight pivot', function (): void {
    [, $flight, $subfleet, $aircraft, $sibling] = flightWithFleet();

    $subfleets = $this->get('/api/flights')->assertOk()->json('data.0.subfleets');

    expectFleetShape($subfleets, $flight, $subfleet, [$aircraft, $sibling], pivot: true, aircraftBid: true);
});

test('flight list with bid subfleets carry no pivot', function (bool $locked): void {
    [$user, $flight, $subfleet, $aircraft, $sibling] = flightWithFleet();
    Bid::create(['user_id' => $user->id, 'flight_id' => $flight->id, 'aircraft_id' => $locked ? $aircraft->id : null]);

    $subfleets = $this->get('/api/flights?with=bid')->assertOk()->json('data.0.subfleets');

    expectFleetShape($subfleets, $flight, $subfleet, [$aircraft, $sibling], pivot: false, aircraftBid: false);
})->with(['locked to an aircraft' => true, 'without aircraft' => false]);

test('single flight subfleets carry no pivot', function (): void {
    [, $flight, $subfleet, $aircraft, $sibling] = flightWithFleet();

    $subfleets = $this->get('/api/flights/'.$flight->id)->assertOk()->json('data.subfleets');

    expectFleetShape($subfleets, $flight, $subfleet, [$aircraft, $sibling], pivot: false, aircraftBid: false);
});

test('single flight with bid subfleets carry no pivot', function (bool $locked): void {
    [$user, $flight, $subfleet, $aircraft, $sibling] = flightWithFleet();
    Bid::create(['user_id' => $user->id, 'flight_id' => $flight->id, 'aircraft_id' => $locked ? $aircraft->id : null]);

    $subfleets = $this->get('/api/flights/'.$flight->id.'?with=bid')->assertOk()->json('data.subfleets');

    expectFleetShape($subfleets, $flight, $subfleet, [$aircraft, $sibling], pivot: false, aircraftBid: false);
})->with(['locked to an aircraft' => true, 'without aircraft' => false]);

test('bid list subfleets carry the flight pivot', function (bool $locked): void {
    [$user, $flight, $subfleet, $aircraft, $sibling] = flightWithFleet();
    Bid::create(['user_id' => $user->id, 'flight_id' => $flight->id, 'aircraft_id' => $locked ? $aircraft->id : null]);

    $subfleets = $this->get('/api/user/bids')->assertOk()->json('data.0.flight.subfleets');

    expectFleetShape($subfleets, $flight, $subfleet, [$aircraft, $sibling], pivot: true, aircraftBid: true);
})->with(['locked to an aircraft' => true, 'without aircraft' => false]);

test('single bid locked to an aircraft carries the flight pivot', function (): void {
    [$user, $flight, $subfleet, $aircraft] = flightWithFleet();
    $bid = Bid::create(['user_id' => $user->id, 'flight_id' => $flight->id, 'aircraft_id' => $aircraft->id]);

    $subfleets = $this->get('/api/user/bids/'.$bid->id)->assertOk()->json('data.flight.subfleets');

    expectFleetShape($subfleets, $flight, $subfleet, [$aircraft], pivot: true, aircraftBid: false);
});

test('single bid without aircraft carries no pivot', function (): void {
    [$user, $flight, $subfleet, $aircraft, $sibling] = flightWithFleet();
    $bid = Bid::create(['user_id' => $user->id, 'flight_id' => $flight->id]);

    $subfleets = $this->get('/api/user/bids/'.$bid->id)->assertOk()->json('data.flight.subfleets');

    expectFleetShape($subfleets, $flight, $subfleet, [$aircraft, $sibling], pivot: false, aircraftBid: true);
});

test('flight aircraft list returns the aircraft columns and counts', function (): void {
    [, $flight, , $aircraft, $sibling] = flightWithFleet();

    $rows = $this->get('/api/flights/'.$flight->id.'/aircraft')->assertOk()->json();

    // Raw models, not AircraftResource: no `ident`, plus the two counts.
    $keys = [...array_diff(AIRCRAFT_KEYS, ['ident']), 'bid_count', 'simbriefs_count'];
    sort($keys);

    expect(array_column($rows, 'id'))->toEqualCanonicalizing([$aircraft->id, $sibling->id])
        ->and(sortedKeys($rows[0]))->toBe($keys);
});
