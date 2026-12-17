<?php

declare(strict_types=1);

use App\Exceptions\BidExistsForAircraft;
use App\Features\AircraftHolds\Actions\HoldAircraft;
use App\Features\Bids\Actions\PlaceBid;
use App\Features\Bids\Actions\ReassignBidAircraft;
use App\Features\Tour\Models\UserTour;
use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\Bid;
use App\Models\Flight;
use App\Models\Subfleet;
use App\Models\User;
use Illuminate\Validation\ValidationException;

beforeEach(function (): void {
    tourSettingsBaseline();
    updateSetting('operations.block_aircraft', true);
});

/**
 * @return array{user: User, flight: Flight, aircraft: Aircraft}
 */
function reassignFixture(): array
{
    $departure = Airport::factory()->create();
    $user = User::factory()->create(['curr_airport_id' => $departure->id]);
    $subfleet = Subfleet::factory()->create(['airline_id' => $user->airline_id]);
    $aircraft = Aircraft::factory()->create(['subfleet_id' => $subfleet->id, 'airport_id' => $departure->id]);
    $flight = Flight::factory()->hasAttached($subfleet)->create([
        'airline_id'     => $user->airline_id,
        'dpt_airport_id' => $departure->id,
    ]);

    return ['user' => $user, 'flight' => $flight, 'aircraft' => $aircraft];
}

it('moves a plain bid hold and clears the release marker', function (): void {
    ['user' => $user, 'flight' => $flight, 'aircraft' => $first] = reassignFixture();
    $second = Aircraft::factory()->create(['subfleet_id' => $first->subfleet_id, 'airport_id' => $first->airport_id]);
    $bid = app(PlaceBid::class)->handle($flight, $user, $first);
    $bid->forceFill(['aircraft_released_at' => now()])->save();

    $result = app(ReassignBidAircraft::class)->handle($bid, $second);

    expect($result->aircraft_id)->toBe($second->id)
        ->and($result->aircraft_released_at)->toBeNull()
        ->and($second->refresh()->isHeldBy($bid))->toBeTrue()
        ->and($second->held_for_user_id)->toBe($user->id)
        ->and($first->refresh()->held_by_type)->toBeNull();
});

it('gives a bid without an aircraft one', function (): void {
    updateSetting('operations.block_aircraft', false);
    ['user' => $user, 'flight' => $flight, 'aircraft' => $aircraft] = reassignFixture();
    $bid = app(PlaceBid::class)->handle($flight, $user);
    updateSetting('operations.block_aircraft', true);

    app(ReassignBidAircraft::class)->handle($bid, $aircraft);

    expect($bid->fresh()->aircraft_id)->toBe($aircraft->id)
        ->and($aircraft->refresh()->isHeldBy($bid))->toBeTrue();
});

it('moves the whole run when the bid is a tour leg', function (): void {
    ['user' => $user, 'flights' => $flights, 'aircraft' => $first, 'subfleet' => $subfleet] = makeTour(3);
    $second = Aircraft::factory()->create(['subfleet_id' => $subfleet->id, 'airport_id' => $first->airport_id]);
    app(PlaceBid::class)->handle($flights[0], $user, $first);
    $tour = UserTour::query()->where('user_id', $user->id)->sole();
    $legBid = Bid::query()->where('user_tour_id', $tour->id)->where('flight_id', $flights[1]->id)->sole();

    app(ReassignBidAircraft::class)->handle($legBid, $second);

    expect($second->refresh()->isHeldBy($tour))->toBeTrue()
        ->and($first->refresh()->held_by_type)->toBeNull()
        ->and($tour->fresh()->aircraft_id)->toBe($second->id)
        ->and(Bid::query()->where('user_tour_id', $tour->id)->pluck('aircraft_id')->unique()->all())->toBe([$second->id]);
});

it('refuses an aircraft held for another pilot and changes nothing', function (): void {
    ['user' => $user, 'flight' => $flight, 'aircraft' => $first] = reassignFixture();
    $second = Aircraft::factory()->create(['subfleet_id' => $first->subfleet_id, 'airport_id' => $first->airport_id]);
    $bid = app(PlaceBid::class)->handle($flight, $user, $first);

    $other = User::factory()->create(['curr_airport_id' => $first->airport_id, 'airline_id' => $user->airline_id]);
    $otherBid = Bid::factory()->create(['user_id' => $other->id, 'flight_id' => $flight->id]);
    app(HoldAircraft::class)->handle($second, $otherBid, $other);

    expect(fn () => app(ReassignBidAircraft::class)->handle($bid, $second))->toThrow(BidExistsForAircraft::class);

    expect($bid->fresh()->aircraft_id)->toBe($first->id)
        ->and($first->refresh()->isHeldBy($bid))->toBeTrue()
        ->and($second->refresh()->isHeldBy($otherBid))->toBeTrue();
});

it('refuses an aircraft the pilot could not bid with', function (): void {
    ['user' => $user, 'flight' => $flight, 'aircraft' => $first] = reassignFixture();
    $bid = app(PlaceBid::class)->handle($flight, $user, $first);
    $stranger = Aircraft::factory()->create(['subfleet_id' => Subfleet::factory()->create()->id]);

    expect(fn () => app(ReassignBidAircraft::class)->handle($bid, $stranger))->toThrow(ValidationException::class);

    expect($bid->fresh()->aircraft_id)->toBe($first->id);
});
