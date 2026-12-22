<?php

declare(strict_types=1);

require_once __DIR__.'/../../Airside/Flights/Support.php';

use App\Features\Bids\Livewire\AssignmentDrawer;
use App\Features\Bids\Livewire\BidList;
use App\Models\Aircraft;
use App\Models\Bid;
use App\Models\Flight;
use App\Models\Subfleet;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

const RELEASED_NOTICE = 'Your aircraft was released. Pick another before generating a flight plan.';

/**
 * @return array{user: User, flight: Flight, subfleet: Subfleet, aircraft: Aircraft}
 */
function releasedBidFixture(): array
{
    $user = User::factory()->create();
    $subfleet = Subfleet::factory()->create(['airline_id' => $user->airline_id]);
    $aircraft = Aircraft::factory()->create(['subfleet_id' => $subfleet->id]);
    $flight = Flight::factory()->hasAttached($subfleet)->create(['airline_id' => $user->airline_id]);

    return ['user' => $user, 'flight' => $flight, 'subfleet' => $subfleet, 'aircraft' => $aircraft];
}

function releasedBid(User $user, Flight $flight): Bid
{
    return Bid::unguarded(fn (): Bid => Bid::create([
        'user_id'              => $user->id,
        'flight_id'            => $flight->id,
        'aircraft_released_at' => Carbon::now('UTC'),
    ]));
}

it('returns the flight eligible subfleets for a bid without aircraft', function (): void {
    updateSetting('operations.restrict_aircraft_to_rank', false);
    updateSetting('operations.restrict_aircraft_to_typerating', false);
    ['user' => $user, 'flight' => $flight, 'subfleet' => $subfleet, 'aircraft' => $aircraft] = releasedBidFixture();
    apiAs($user);

    releasedBid($user, $flight);

    $body = $this->get('/api/flights/'.$flight->id.'?with=bid')->assertOk()->json('data');

    expect($body['subfleets'])->toHaveCount(1)
        ->and($body['subfleets'][0]['id'])->toBe($subfleet->id)
        ->and(array_column($body['subfleets'][0]['aircraft'], 'id'))->toContain($aircraft->id);

    $listed = $this->get('/api/flights?with=bid&flight_id='.$flight->id)->assertOk()->json('data.0');
    expect($listed['subfleets'])->toHaveCount(1);
});

it('leaves aircraft held for another pilot out of the fallback subfleets', function (): void {
    updateSetting('operations.block_aircraft', true);
    updateSetting('operations.restrict_aircraft_to_rank', false);
    updateSetting('operations.restrict_aircraft_to_typerating', false);
    ['user' => $user, 'flight' => $flight, 'subfleet' => $subfleet, 'aircraft' => $aircraft] = releasedBidFixture();
    $held = Aircraft::factory()->create(['subfleet_id' => $subfleet->id]);
    DB::table('aircraft')->where('id', $held->id)->update([
        'held_by_type'     => 'App\Modules\Foo',
        'held_by_id'       => '7',
        'held_for_user_id' => User::factory()->create()->id,
    ]);
    apiAs($user);

    releasedBid($user, $flight);

    $body = $this->get('/api/flights/'.$flight->id.'?with=bid')->assertOk()->json('data');
    $listed = array_column($body['subfleets'][0]['aircraft'], 'id');

    expect($listed)->toContain($aircraft->id)
        ->and($listed)->not->toContain($held->id);
});

it('still returns only the bid subfleet when the bid has an aircraft', function (): void {
    updateSetting('operations.restrict_aircraft_to_rank', false);
    updateSetting('operations.restrict_aircraft_to_typerating', false);
    ['user' => $user, 'flight' => $flight, 'subfleet' => $subfleet, 'aircraft' => $aircraft] = releasedBidFixture();
    $other = Subfleet::factory()->create(['airline_id' => $user->airline_id]);
    $flight->subfleets()->attach($other->id);
    apiAs($user);

    Bid::create(['user_id' => $user->id, 'flight_id' => $flight->id, 'aircraft_id' => $aircraft->id]);

    $body = $this->get('/api/flights/'.$flight->id.'?with=bid')->assertOk()->json('data');

    expect($body['subfleets'])->toHaveCount(1)
        ->and($body['subfleets'][0]['id'])->toBe($subfleet->id);
});

it('shows the released notice on the Airside bid list', function (): void {
    useAirside();
    airsideFlightsBaseline();
    $this->withoutVite();
    $fixture = airsideDispatchFixture();
    releasedBid($fixture['user'], $fixture['flight']);

    Livewire::actingAs($fixture['user'])->test(BidList::class)->assertSee(RELEASED_NOTICE);
});

it('does not show the released notice for a bid that was never released', function (): void {
    useAirside();
    airsideFlightsBaseline();
    $this->withoutVite();
    $fixture = airsideDispatchFixture();
    Bid::query()->create(['user_id' => $fixture['user']->id, 'flight_id' => $fixture['flight']->id]);

    Livewire::actingAs($fixture['user'])->test(BidList::class)->assertDontSee('Your aircraft was released');
});

it('shows the released notice in the Airside assignment drawer', function (): void {
    useAirside();
    airsideFlightsBaseline();
    $this->withoutVite();
    $fixture = airsideDispatchFixture();
    releasedBid($fixture['user'], $fixture['flight']);

    Livewire::actingAs($fixture['user'])->test(AssignmentDrawer::class)
        ->call('show', $fixture['flight']->id)
        ->assertSee(RELEASED_NOTICE);
});
