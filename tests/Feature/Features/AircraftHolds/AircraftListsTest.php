<?php

declare(strict_types=1);

use App\Features\AircraftHolds\Actions\HoldAircraft;
use App\Features\Bids\Queries\EligibleAircraft;
use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\Bid;
use App\Models\Flight;
use App\Models\SimBrief;
use App\Models\Subfleet;
use App\Models\User;

beforeEach(function (): void {
    tourSettingsBaseline();
    updateSetting('operations.block_aircraft', true);
});

/**
 * One flight with two aircraft: the first held for another pilot, the second held for the viewing pilot.
 *
 * @return array{user: User, other: User, flight: Flight, held: Aircraft, own: Aircraft, free: Aircraft}
 */
function aircraftListFixture(): array
{
    $departure = Airport::factory()->create();
    $user = User::factory()->create(['curr_airport_id' => $departure->id]);
    $other = User::factory()->create(['airline_id' => $user->airline_id, 'curr_airport_id' => $departure->id]);
    $subfleet = Subfleet::factory()->create(['airline_id' => $user->airline_id]);
    $flight = Flight::factory()->hasAttached($subfleet)->create([
        'airline_id'     => $user->airline_id,
        'dpt_airport_id' => $departure->id,
    ]);

    [$held, $own, $free] = Aircraft::factory()->count(3)->create([
        'subfleet_id' => $subfleet->id,
        'airport_id'  => $departure->id,
    ])->all();

    app(HoldAircraft::class)->handle($held, Bid::factory()->create(['user_id' => $other->id]), $other);
    app(HoldAircraft::class)->handle($own, Bid::factory()->create(['user_id' => $user->id]), $user);

    return ['user' => $user, 'other' => $other, 'flight' => $flight, 'held' => $held, 'own' => $own, 'free' => $free];
}

it('hides an aircraft held for another pilot from the API aircraft list', function (): void {
    ['user' => $user, 'flight' => $flight, 'held' => $held, 'own' => $own, 'free' => $free] = aircraftListFixture();
    apiAs($user);

    $ids = collect($this->get('/api/flights/'.$flight->id.'/aircraft')->assertOk()->json())->pluck('id');

    expect($ids)->not->toContain($held->id)
        ->and($ids)->toContain($own->id)
        ->and($ids)->toContain($free->id);
});

it('keeps the booking counts in the API aircraft list response', function (): void {
    ['user' => $user, 'flight' => $flight, 'own' => $own] = aircraftListFixture();
    apiAs($user);

    $row = collect($this->get('/api/flights/'.$flight->id.'/aircraft')->assertOk()->json())->firstWhere('id', $own->id);

    expect($row)->toHaveKeys(['bid_count', 'simbriefs_count']);
});

it('hides it from EligibleAircraft', function (): void {
    ['user' => $user, 'flight' => $flight, 'held' => $held, 'own' => $own, 'free' => $free] = aircraftListFixture();

    $ids = new EligibleAircraft()->for($flight, $user)->pluck('aircraft.id');

    expect($ids)->not->toContain($held->id)
        ->and($ids)->toContain($own->id)
        ->and($ids)->toContain($free->id);
});

it('hides it from the seven SimBrief aircraft picker', function (): void {
    ['user' => $user, 'flight' => $flight, 'held' => $held, 'own' => $own, 'free' => $free] = aircraftListFixture();
    updateSetting('general.theme', 'seven');
    updateSetting('simbrief.api_key', 'key');
    $user->update(['simbrief_username' => 'pilot']);

    $response = $this->actingAs($user)->get(route('frontend.simbrief.generate', ['flight_id' => $flight->id]))->assertOk();
    $ids = $response->viewData('aircrafts')->pluck('id');

    expect($ids)->not->toContain($held->id)
        ->and($ids)->toContain($own->id)
        ->and($ids)->toContain($free->id);
});

it('shows an aircraft with only an unused OFP of another pilot as it holds nothing', function (): void {
    ['user' => $user, 'other' => $other, 'flight' => $flight, 'free' => $free] = aircraftListFixture();
    SimBrief::factory()->create(['user_id' => $other->id, 'flight_id' => $flight->id, 'aircraft_id' => $free->id]);
    apiAs($user);

    $ids = collect($this->get('/api/flights/'.$flight->id.'/aircraft')->assertOk()->json())->pluck('id');

    expect($ids)->toContain($free->id)
        ->and(new EligibleAircraft()->for($flight, $user)->pluck('aircraft.id'))->toContain($free->id);
});

it('lists every aircraft when blocking is off', function (): void {
    ['user' => $user, 'flight' => $flight, 'held' => $held] = aircraftListFixture();
    updateSetting('operations.block_aircraft', false);

    expect(new EligibleAircraft()->for($flight, $user)->pluck('aircraft.id'))->toContain($held->id);
});
