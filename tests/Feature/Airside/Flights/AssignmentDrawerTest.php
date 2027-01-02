<?php

declare(strict_types=1);

require_once __DIR__.'/Support.php';

use App\Enums\AircraftStatus;
use App\Features\Bids\Actions\PlaceBid;
use App\Features\Bids\Livewire\AssignmentDrawer;
use App\Features\Hooks\Facades\Hooks;
use App\Hooks\Gates\GatePlacingBid;
use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\Bid;
use App\Models\Flight;
use App\Models\Subfleet;
use App\Models\User;
use Livewire\Livewire;

/**
 * 7.2: the assignment drawer: dispatch load, subfleet then aircraft, every error
 * the JSON endpoint returns, the overview and the OFP jump.
 */
beforeEach(function (): void {
    useAirside();
    airsideFlightsBaseline();
    $this->withoutVite();
    $this->fixture = airsideDispatchFixture();
    $this->actingAs($this->fixture['user']);
});

function openDrawer(string $flightId)
{
    return Livewire::test(AssignmentDrawer::class)->dispatch('assignment-drawer.open', flightId: $flightId);
}

it('opens on the selection step', function (): void {
    openDrawer($this->fixture['flight']->id)
        ->assertSet('open', true)
        ->assertSet('state', 'selecting');
});

it('loads the eligible aircraft for the chosen subfleet and keeps the choice', function (): void {
    $component = openDrawer($this->fixture['flight']->id)
        ->call('selectSubfleet', $this->fixture['subfleet']->id)
        ->assertSet('subfleetId', $this->fixture['subfleet']->id);

    expect(array_column($component->instance()->aircraftPage('', 1)['options'], 'value'))->toBe([$this->fixture['aircraft']->id]);

    $component->call('selectAircraft', $this->fixture['aircraft']->id)
        ->assertSet('aircraftId', $this->fixture['aircraft']->id);
});

it('loads no aircraft for a subfleet with none eligible', function (): void {
    $empty = Subfleet::factory()->create(['airline_id' => $this->fixture['airline']->id]);
    $this->fixture['flight']->subfleets()->attach($empty);

    $component = openDrawer($this->fixture['flight']->id)->call('selectSubfleet', $empty->id);

    expect($component->instance()->dispatchPayload['subfleets']->firstWhere('id', $empty->id)->eligibleAircraftCount)->toBe(0)
        ->and($component->instance()->aircraftPage('', 1))->toBe(['options' => [], 'hasMore' => false]);

    $component->assertSee(__('airside.bids.no_eligible_aircraft'));
});

it('pages the aircraft 50 at a time', function (): void {
    Aircraft::factory()->count(50)->create([
        'subfleet_id' => $this->fixture['subfleet']->id,
        'airport_id'  => $this->fixture['departure']->id,
    ]);

    $drawer = openDrawer($this->fixture['flight']->id)
        ->call('selectSubfleet', $this->fixture['subfleet']->id)
        ->instance();
    $first = $drawer->aircraftPage('', 1);
    $second = $drawer->aircraftPage('', 2);

    expect($first['options'])->toHaveCount(50)
        ->and($first['hasMore'])->toBeTrue()
        ->and($second['options'])->toHaveCount(1)
        ->and($second['hasMore'])->toBeFalse()
        ->and(array_unique(array_column([...$first['options'], ...$second['options']], 'value')))->toHaveCount(51);
});

it('searches the aircraft by registration, ICAO type and airport', function (string $search, array $found): void {
    // A catalog airport's id is not its ICAO.
    $zurich = Airport::factory()->create(['id' => 'cat-1', 'icao' => 'LSZH']);
    $geneva = Airport::factory()->create(['id' => 'cat-2', 'icao' => 'LSGG']);
    $this->fixture['aircraft']->update(['registration' => 'ZZ-AAA', 'icao' => 'A320', 'airport_id' => $geneva->id]);
    Aircraft::factory()->create([
        'subfleet_id'  => $this->fixture['subfleet']->id,
        'registration' => 'HB-JCA',
        'icao'         => 'BCS3',
        'airport_id'   => $zurich->id,
    ]);

    $page = openDrawer($this->fixture['flight']->id)
        ->call('selectSubfleet', $this->fixture['subfleet']->id)
        ->instance()
        ->aircraftPage($search, 1);

    expect(array_column($page['options'], 'label'))->toBe($found);
})->with([
    'registration'       => ['b-jc', ['HB-JCA · BCS3 · LSZH']],
    'type'               => ['bcs', ['HB-JCA · BCS3 · LSZH']],
    'airport'            => [' lszh ', ['HB-JCA · BCS3 · LSZH']],
    'nothing'            => ['QQQQ', []],
    'a literal wildcard' => ['%', []],
]);

it('never finds an aircraft the pilot may not take', function (): void {
    $this->fixture['aircraft']->update(['registration' => 'ZZ-AAA', 'status' => AircraftStatus::STORED]);
    Aircraft::factory()->create(['registration' => 'ZZ-BBB']);

    $page = openDrawer($this->fixture['flight']->id)
        ->call('selectSubfleet', $this->fixture['subfleet']->id)
        ->instance()
        ->aircraftPage('ZZ-', 1);

    expect($page['options'])->toBe([]);
});

it('returns no page when the flight is gone or no subfleet is chosen', function (): void {
    $component = openDrawer($this->fixture['flight']->id);

    expect($component->instance()->aircraftPage('', 1))->toBeNull();

    $component->call('selectSubfleet', $this->fixture['subfleet']->id);
    $this->fixture['flight']->update(['visible' => false]);

    expect($component->instance()->aircraftPage('', 1))->toBeNull();
});

it('shows the chosen aircraft when it is not on the first page', function (): void {
    Aircraft::factory()->count(50)->create(['subfleet_id' => $this->fixture['subfleet']->id, 'icao' => 'A320']);
    $this->fixture['aircraft']->update(['registration' => 'ZZ-LAST', 'icao' => 'ZZZZ']);

    openDrawer($this->fixture['flight']->id)
        ->call('selectSubfleet', $this->fixture['subfleet']->id)
        ->assertDontSee('ZZ-LAST')
        ->call('selectAircraft', $this->fixture['aircraft']->id)
        ->assertSee('ZZ-LAST');
});

it('places a flight-only bid and switches to the overview in place', function (): void {
    openDrawer($this->fixture['flight']->id)
        ->call('submit')
        ->assertSet('state', 'overview')
        ->assertSet('failureMessage', null)
        ->assertDispatched('bids-updated', count: 1);

    expect(Bid::query()->where('flight_id', $this->fixture['flight']->id)->count())->toBe(1);
});

it('places a bid with an aircraft', function (): void {
    openDrawer($this->fixture['flight']->id)
        ->call('selectSubfleet', $this->fixture['subfleet']->id)
        ->call('selectAircraft', $this->fixture['aircraft']->id)
        ->call('submit')
        ->assertSet('state', 'overview');

    expect(Bid::query()->first()->aircraft_id)->toBe($this->fixture['aircraft']->id);
});

it('opens on the overview when the pilot already has a bid', function (): void {
    Bid::query()->create(['user_id' => $this->fixture['user']->id, 'flight_id' => $this->fixture['flight']->id]);

    openDrawer($this->fixture['flight']->id)
        ->assertSet('state', 'overview');
});

it('goes to OFP planning after a first bid when SimBrief is on', function (): void {
    updateSetting('simbrief.api_key', 'key');

    $component = openDrawer($this->fixture['flight']->id)->call('submit');
    $bid = Bid::query()->firstOrFail();

    $component->assertRedirect(route('frontend.ofp.planning', ['bid_id' => $bid->id]));
});

it('refuses a bid without an aircraft when one is required', function (): void {
    updateSetting('bids.block_aircraft', true);

    openDrawer($this->fixture['flight']->id)
        ->call('submit')
        ->assertSet('failureType', 'validation')
        ->assertSet('failureMessage', 'Select an aircraft before placing this bid.')
        ->assertSet('state', 'selecting');

    expect(Bid::query()->count())->toBe(0);
});

it('reports the pilot bid limit', function (): void {
    updateSetting('bids.allow_multiple_bids', false);
    $other = airsideDispatchFixture($this->fixture['user']);
    Bid::query()->create(['user_id' => $this->fixture['user']->id, 'flight_id' => $other['flight']->id]);

    openDrawer($this->fixture['flight']->id)
        ->call('submit')
        ->assertSet('failureType', 'pilot-limit')
        ->assertSet('state', 'selecting')
        ->assertSet('failureMessage', fn ($message): bool => filled($message));
});

it('reports a flight another pilot already holds', function (): void {
    updateSetting('bids.disable_flight_on_bid', true);
    Bid::query()->create(['user_id' => User::factory()->create()->id, 'flight_id' => $this->fixture['flight']->id]);

    openDrawer($this->fixture['flight']->id)
        ->call('submit')
        ->assertSet('failureType', 'flight-conflict')
        ->assertSet('failureMessage', fn ($message): bool => filled($message));
});

it('reports an aircraft conflict, refetches the lists and clears the choice', function (): void {
    updateSetting('bids.block_aircraft', true);

    $component = openDrawer($this->fixture['flight']->id)
        ->call('selectSubfleet', $this->fixture['subfleet']->id)
        ->call('selectAircraft', $this->fixture['aircraft']->id);

    // Another pilot takes the aircraft while the drawer is open.
    $otherFlight = Flight::factory()->hasAttached($this->fixture['subfleet'])->create([
        'airline_id'     => $this->fixture['airline']->id,
        'dpt_airport_id' => $this->fixture['departure']->id,
        'arr_airport_id' => $this->fixture['arrival']->id,
    ]);
    $otherPilot = User::factory()->create([
        'airline_id'      => $this->fixture['airline']->id,
        'curr_airport_id' => $this->fixture['departure']->id,
    ]);
    app(PlaceBid::class)->handle($otherFlight, $otherPilot, $this->fixture['aircraft']);

    $component->call('submit')
        ->assertSet('failureType', 'aircraft-conflict')
        ->assertSet('failureMessage', 'A bid already exists for this aircraft')
        ->assertSet('aircraftId', null)
        ->assertSet('subfleetId', null)
        ->assertSet('editingSubfleet', true);

    expect(Bid::query()->where('user_id', $this->fixture['user']->id)->count())->toBe(0);
});

it('reports a stale aircraft that no longer exists', function (): void {
    $component = openDrawer($this->fixture['flight']->id)
        ->call('selectSubfleet', $this->fixture['subfleet']->id)
        ->set('aircraftId', 987654)
        ->call('submit')
        ->assertSet('failureType', 'stale-aircraft')
        ->assertSet('failureMessage', 'This aircraft is no longer available. Refresh the aircraft list.')
        ->assertSet('aircraftId', null)
        ->assertSet('subfleetId', null);

    expect($component->get('state'))->toBe('selecting');
});

it('reports a stale aircraft that is no longer eligible and clears it', function (): void {
    $component = openDrawer($this->fixture['flight']->id)
        ->call('selectSubfleet', $this->fixture['subfleet']->id)
        ->call('selectAircraft', $this->fixture['aircraft']->id);

    Aircraft::query()->whereKey($this->fixture['aircraft']->id)->update(['status' => AircraftStatus::STORED]);

    $component->call('submit')
        ->assertSet('failureType', 'stale-aircraft')
        ->assertSet('failureMessage', 'This aircraft is no longer eligible. Refresh the aircraft list.')
        ->assertSet('aircraftId', null)
        ->assertSet('subfleetId', null);
});

it('reports a bid an addon gate denies', function (): void {
    Hooks::fake()->deny(GatePlacingBid::class, 'Complete your checkride first');

    openDrawer($this->fixture['flight']->id)
        ->call('submit')
        ->assertSet('failureType', 'hook-denied')
        ->assertSet('failureMessage', 'Complete your checkride first')
        ->assertSet('state', 'selecting');

    expect(Bid::query()->count())->toBe(0);
});

it('ends in the error state when the flight cannot be loaded', function (): void {
    $stranger = Flight::factory()->create(['airline_id' => $this->fixture['airline']->id, 'visible' => false]);

    openDrawer($stranger->id)
        ->assertSet('state', 'error')
        ->call('load')
        ->assertSet('state', 'error');
});

it('reports the closed event with whether a bid changed', function (): void {
    $flightId = $this->fixture['flight']->id;

    openDrawer($flightId)
        ->call('close')
        ->assertDispatched('assignment-drawer.closed', flightId: $flightId, changed: false)
        ->assertSet('open', false)
        ->assertSet('flightId', null);

    openDrawer($flightId)
        ->call('submit')
        ->call('close')
        ->assertDispatched('assignment-drawer.closed', flightId: $flightId, changed: true);
});
