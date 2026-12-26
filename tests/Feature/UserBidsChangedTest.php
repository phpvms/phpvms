<?php

declare(strict_types=1);

use App\Events\UserBidsChanged;
use App\Features\AircraftHolds\Enums\AircraftReleaseReason;
use App\Features\AircraftHolds\Events\AircraftReleased;
use App\Features\Bids\Actions\PlaceBid;
use App\Features\Tour\TourService;
use App\Models\Aircraft;
use App\Models\Bid;
use App\Models\Flight;
use App\Models\SimBrief;
use App\Models\User;
use App\Services\BidService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

/** @return list<int> */
function announcedPilots(): array
{
    return Event::dispatched(UserBidsChanged::class)
        ->map(fn (array $call): int => $call[0]->userId)
        ->sort()->values()->all();
}

it('sends nothing for a change that rolls back', function (): void {
    $bid = Bid::factory()->create([
        'user_id'   => User::factory()->create()->id,
        'flight_id' => Flight::factory()->create()->id,
    ]);
    Event::fake([UserBidsChanged::class]);

    rescue(fn () => DB::transaction(function () use ($bid): never {
        app(BidService::class)->forgetBids($bid->newCollection([$bid]));

        throw new RuntimeException('roll back');
    }), report: false);

    Event::assertNotDispatched(UserBidsChanged::class);
});

it('tells every pilot whose bid a flight deletion removes', function (): void {
    $flight = Flight::factory()->create();
    $pilots = User::factory()->count(2)->create();
    foreach ($pilots as $pilot) {
        Bid::factory()->create(['user_id' => $pilot->id, 'flight_id' => $flight->id]);
    }
    Event::fake([UserBidsChanged::class]);

    $flight->delete();

    expect(announcedPilots())->toBe($pilots->pluck('id')->sort()->values()->all());
});

it('tells the pilot whose bids lose a released aircraft', function (): void {
    updateSetting('operations.block_aircraft', true);
    $pilot = User::factory()->create();
    $aircraft = Aircraft::factory()->create();
    Bid::factory()->count(2)->sequence(
        fn (): array => ['flight_id' => Flight::factory()->create()->id],
    )->create(['user_id' => $pilot->id, 'aircraft_id' => $aircraft->id]);
    Event::fake([UserBidsChanged::class]);

    event(new AircraftReleased($aircraft, Bid::class, '0', $pilot->id, AircraftReleaseReason::Expired));

    expect(announcedPilots())->toBe([$pilot->id]);
});

it('tells the pilot once when a whole tour is cancelled', function (): void {
    tourSettingsBaseline();
    $tour = makeTour(3);
    app(TourService::class)->start($tour['flights'][0], $tour['user'], $tour['aircraft']);
    Event::fake([UserBidsChanged::class]);

    app(TourService::class)->cancelLiveToursFor($tour['user']);

    expect(announcedPilots())->toBe([$tour['user']->id]);
});

it('tells the pilot of a new bid', function (): void {
    $flight = Flight::factory()->create();
    $pilot = User::factory()->create(['airline_id' => $flight->airline_id]);
    Event::fake([UserBidsChanged::class]);

    app(PlaceBid::class)->handle($flight, $pilot);

    expect(announcedPilots())->toBe([$pilot->id]);
});

it('tells the pilot when an OFP of a flight is made, taken off it or removed, but not on an empty save', function (): void {
    $pilot = User::factory()->create();
    Event::fake([UserBidsChanged::class]);

    $brief = SimBrief::factory()->create(['user_id' => $pilot->id, 'flight_id' => Flight::factory()->create()->id]);
    $brief->save();
    Event::assertDispatchedTimes(UserBidsChanged::class, 1);

    $brief->update(['flight_id' => null]);
    Event::assertDispatchedTimes(UserBidsChanged::class, 2);

    $brief->delete();
    Event::assertDispatchedTimes(UserBidsChanged::class, 2);
});
