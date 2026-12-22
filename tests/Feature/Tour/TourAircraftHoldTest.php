<?php

declare(strict_types=1);

use App\Cron\FiveMinute\ReleaseExpiredAircraftHolds;
use App\Events\CronFiveMinute;
use App\Exceptions\BidExistsForAircraft;
use App\Features\Bids\Actions\PlaceBid;
use App\Features\Tour\Models\UserTour;
use App\Features\Tour\TourService;
use App\Models\Aircraft;
use App\Models\Bid;
use App\Models\Flight;
use App\Models\Pirep;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;

beforeEach(function (): void {
    tourSettingsBaseline();
    updateSetting('operations.block_aircraft', true);
    Carbon::setTestNow('2026-12-02 12:00:00');
});

afterEach(function (): void {
    Carbon::setTestNow();
});

/**
 * Prefile a tour leg through the ACARS API, as the pilot.
 */
function prefileTourLegThroughApi(User $user, Flight $flight, Aircraft $aircraft): TestResponse
{
    apiAs($user);

    return test()->post('/api/pireps/prefile', [
        'airline_id'     => $flight->airline_id,
        'aircraft_id'    => $aircraft->id,
        'flight_id'      => $flight->id,
        'flight_number'  => $flight->flight_number,
        'dpt_airport_id' => $flight->dpt_airport_id,
        'arr_airport_id' => $flight->arr_airport_id,
        'level'          => 38000,
        'source_name'    => 'TourAircraftHoldTest',
    ]);
}

it('holds the aircraft for the pilot when a tour starts', function (): void {
    ['user' => $user, 'flights' => $flights, 'aircraft' => $aircraft] = makeTour(3);

    app(PlaceBid::class)->handle($flights[0], $user, $aircraft);

    $tour = UserTour::query()->where('user_id', $user->id)->sole();
    $aircraft->refresh();

    expect($aircraft->isHeldBy($tour))->toBeTrue()
        ->and($aircraft->held_for_user_id)->toBe($user->id)
        ->and($aircraft->held_until->equalTo(Carbon::now('UTC')->addDays(7)))->toBeTrue()
        ->and($tour->aircraft_id)->toBe($aircraft->id)
        ->and(Bid::query()->where('user_tour_id', $tour->id)->pluck('aircraft_id')->unique()->all())->toBe([$aircraft->id])
        ->and($aircraft->holdLabel())->toBe('Tour: '.$tour->name.' ('.$user->ident.')')
        ->and($tour->aircraftHoldUrl())->toBeNull();
});

it('never lapses when aircraft_hold_days is 0', function (): void {
    updateSetting('tours.aircraft_hold_days', 0);
    ['user' => $user, 'flights' => $flights, 'aircraft' => $aircraft] = makeTour(3);

    app(PlaceBid::class)->handle($flights[0], $user, $aircraft);

    $aircraft->refresh();
    expect($aircraft->held_by_type)->toBe(UserTour::class)
        ->and($aircraft->held_until)->toBeNull();
});

it('renews the hold on prefile and on filing a leg', function (): void {
    ['user' => $user, 'flights' => $flights, 'aircraft' => $aircraft] = makeTour(3);
    app(PlaceBid::class)->handle($flights[0], $user, $aircraft);
    $tour = UserTour::query()->where('user_id', $user->id)->sole();

    Carbon::setTestNow('2026-12-04 12:00:00');
    $pirepId = prefileTourLegThroughApi($user, $flights[0], $aircraft)->assertOk()->json('data.id');

    $aircraft->refresh();
    expect($aircraft->isHeldBy($tour))->toBeTrue()
        ->and($aircraft->held_until->equalTo(Carbon::parse('2026-12-11 12:00:00', 'UTC')))->toBeTrue()
        ->and($tour->fresh()->pirep_id)->toBe($pirepId);

    Carbon::setTestNow('2026-12-05 12:00:00');
    test()->post('/api/pireps/'.$pirepId.'/file', ['flight_time' => 60, 'distance' => 400])->assertOk();

    $aircraft->refresh();
    expect($tour->fresh()->legs_completed)->toBe(1)
        ->and($aircraft->isHeldBy($tour))->toBeTrue()
        ->and($aircraft->held_until->equalTo(Carbon::parse('2026-12-12 12:00:00', 'UTC')))->toBeTrue();
});

it('releases the hold when the tour completes, is cancelled or expires', function (): void {
    ['user' => $finisher, 'flights' => $finished, 'aircraft' => $finishedAircraft] = makeTour(2);
    ['user' => $quitter, 'flights' => $cancelled, 'aircraft' => $cancelledAircraft] = makeTour(2);
    ['user' => $sleeper, 'flights' => $expired, 'aircraft' => $expiredAircraft] = makeTour(2);

    app(PlaceBid::class)->handle($finished[0], $finisher, $finishedAircraft);
    app(PlaceBid::class)->handle($cancelled[0], $quitter, $cancelledAircraft);
    app(PlaceBid::class)->handle($expired[0], $sleeper, $expiredAircraft);

    fileTourLeg($finisher, $finished[0], $finishedAircraft);
    expect($finishedAircraft->refresh()->held_by_type)->toBe(UserTour::class);
    fileTourLeg($finisher, $finished[1], $finishedAircraft);

    app(TourService::class)->cancel(UserTour::query()->where('user_id', $quitter->id)->sole());
    app(TourService::class)->expire(UserTour::query()->where('user_id', $sleeper->id)->sole());

    foreach ([$finishedAircraft, $cancelledAircraft, $expiredAircraft] as $aircraft) {
        $aircraft->refresh();
        expect($aircraft->held_by_type)->toBeNull()
            ->and($aircraft->held_by_id)->toBeNull()
            ->and($aircraft->held_for_user_id)->toBeNull()
            ->and($aircraft->held_until)->toBeNull();
    }
});

it('refuses to start a tour on an aircraft held for another pilot', function (): void {
    ['user' => $user, 'flights' => $flights, 'aircraft' => $aircraft] = makeTour(3);
    $other = User::factory()->create(['airline_id' => $user->airline_id, 'curr_airport_id' => $user->curr_airport_id]);
    $otherFlight = Flight::factory()->hasAttached($aircraft->subfleet)->create([
        'airline_id'     => $user->airline_id,
        'dpt_airport_id' => $user->curr_airport_id,
    ]);
    $otherBid = app(PlaceBid::class)->handle($otherFlight, $other, $aircraft);

    expect(fn () => app(PlaceBid::class)->handle($flights[0], $user, $aircraft))
        ->toThrow(BidExistsForAircraft::class);

    expect(UserTour::query()->count())->toBe(0)
        ->and(Bid::query()->where('user_id', $user->id)->count())->toBe(0)
        ->and($aircraft->refresh()->isHeldBy($otherBid))->toBeTrue();
});

it('re-holds and rewrites every remaining leg when the pilot picks again after a lapse', function (): void {
    ['user' => $user, 'flights' => $flights, 'aircraft' => $first, 'subfleet' => $subfleet] = makeTour(3);
    $second = Aircraft::factory()->create(['subfleet_id' => $subfleet->id, 'airport_id' => $flights[1]->dpt_airport_id]);
    app(PlaceBid::class)->handle($flights[0], $user, $first);
    $tour = UserTour::query()->where('user_id', $user->id)->sole();
    fileTourLeg($user, $flights[0], $first);

    Carbon::setTestNow('2026-12-10 12:00:00');
    app(ReleaseExpiredAircraftHolds::class)->handle(new CronFiveMinute());

    expect($first->refresh()->held_by_type)->toBeNull()
        ->and($tour->fresh()->aircraft_id)->toBeNull()
        ->and(Bid::query()->where('user_tour_id', $tour->id)->pluck('aircraft_id')->unique()->all())->toBe([null]);

    app(PlaceBid::class)->handle($flights[1], $user, $second);

    $legBids = Bid::query()->where('user_tour_id', $tour->id)->orderBy('flight_id')->get();
    $second->refresh();

    expect($second->isHeldBy($tour))->toBeTrue()
        ->and($second->held_for_user_id)->toBe($user->id)
        ->and($second->held_until->equalTo(Carbon::parse('2026-12-17 12:00:00', 'UTC')))->toBeTrue()
        ->and($tour->fresh()->aircraft_id)->toBe($second->id)
        ->and($legBids->pluck('flight_id')->sort()->values()->all())->toBe($flights->slice(1)->pluck('id')->sort()->values()->all())
        ->and($legBids->pluck('aircraft_id')->unique()->all())->toBe([$second->id])
        ->and($legBids->pluck('aircraft_released_at')->filter()->all())->toBe([])
        ->and($first->refresh()->held_by_type)->toBeNull();
});

it('moves the hold and every remaining leg when the tour aircraft is reassigned', function (): void {
    ['user' => $user, 'flights' => $flights, 'aircraft' => $first, 'subfleet' => $subfleet] = makeTour(3);
    $second = Aircraft::factory()->create(['subfleet_id' => $subfleet->id, 'airport_id' => $first->airport_id]);
    app(PlaceBid::class)->handle($flights[0], $user, $first);
    $tour = UserTour::query()->where('user_id', $user->id)->sole();

    app(TourService::class)->reassignAircraft($tour, $second);

    expect($second->refresh()->isHeldBy($tour))->toBeTrue()
        ->and($second->held_for_user_id)->toBe($user->id)
        ->and($first->refresh()->held_by_type)->toBeNull()
        ->and($tour->fresh()->aircraft_id)->toBe($second->id)
        ->and(Bid::query()->where('user_tour_id', $tour->id)->pluck('aircraft_id')->unique()->all())->toBe([$second->id]);
});

it('lets the same pilot start a tour on an aircraft their own bid holds', function (): void {
    ['user' => $user, 'flights' => $flights, 'aircraft' => $aircraft] = makeTour(3);
    $ownFlight = Flight::factory()->hasAttached($aircraft->subfleet)->create([
        'airline_id'     => $user->airline_id,
        'dpt_airport_id' => $user->curr_airport_id,
    ]);
    $ownBid = app(PlaceBid::class)->handle($ownFlight, $user, $aircraft);
    expect($aircraft->refresh()->isHeldBy($ownBid))->toBeTrue();

    app(PlaceBid::class)->handle($flights[0], $user, $aircraft);

    $tour = UserTour::query()->where('user_id', $user->id)->sole();
    expect($aircraft->refresh()->isHeldBy($tour))->toBeTrue()
        ->and($aircraft->held_for_user_id)->toBe($user->id)
        ->and(Bid::query()->where('user_tour_id', $tour->id)->count())->toBe(3);
});

it('hands the hold to the leg in flight when the tour is cancelled', function (): void {
    ['user' => $user, 'flights' => $flights, 'aircraft' => $aircraft] = makeTour(2);
    app(PlaceBid::class)->handle($flights[0], $user, $aircraft);
    $pirepId = prefileTourLegThroughApi($user, $flights[0], $aircraft)->assertSuccessful()->json('data.id');

    app(TourService::class)->cancel(UserTour::query()->where('user_id', $user->id)->sole());

    $aircraft->refresh();
    expect($aircraft->held_by_type)->toBe(Pirep::class)
        ->and($aircraft->held_by_id)->toBe($pirepId);
});
