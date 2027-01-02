<?php

declare(strict_types=1);

use App\Cron\FiveMinute\ReleaseExpiredAircraftHolds;
use App\Events\CronFiveMinute;
use App\Features\Bids\Actions\PlaceBid;
use App\Features\Bids\Actions\ReassignBidAircraft;
use App\Features\Tour\Models\UserTour;
use App\Models\Aircraft;
use App\Models\Bid;
use App\Models\Flight;
use App\Models\Pirep;
use App\Models\Subfleet;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Illuminate\Validation\ValidationException;

beforeEach(function (): void {
    tourSettingsBaseline();
    updateSetting('operations.restrict_aircraft_to_flight', true);
});

afterEach(function (): void {
    Carbon::setTestNow();
});

/**
 * Gives the leg a list that holds none of the tour's aircraft.
 */
function closeLeg(Flight $leg): void
{
    $leg->subfleets()->sync([Subfleet::factory()->create(['airline_id' => $leg->airline_id])->id]);
}

/**
 * @return array<string, list<string>> the errors, by field
 */
function refusalOf(Closure $attempt): array
{
    try {
        $attempt();
    } catch (ValidationException $validationException) {
        return $validationException->errors();
    }

    return [];
}

function prefileLeg(User $pilot, Flight $leg, Aircraft $aircraft): TestResponse
{
    apiAs($pilot);

    return test()->post('/api/pireps/prefile', [
        'airline_id'     => $leg->airline_id,
        'aircraft_id'    => $aircraft->id,
        'flight_id'      => $leg->id,
        'flight_number'  => $leg->flight_number,
        'dpt_airport_id' => $leg->dpt_airport_id,
        'arr_airport_id' => $leg->arr_airport_id,
        'source_name'    => 'pest',
    ]);
}

it('refuses to start a tour with an aircraft a later leg does not accept', function (): void {
    ['user' => $pilot, 'flights' => $legs, 'aircraft' => $aircraft] = makeTour(3);
    closeLeg($legs[2]);

    $errors = refusalOf(fn () => app(PlaceBid::class)->handle($legs[0], $pilot, $aircraft));

    expect($errors)->toBe(['aircraftId' => [
        __('tours.errors.aircraft_not_on_leg_start', ['leg' => 3, 'aircraft' => $aircraft->registration]),
    ]])
        ->and($errors['aircraftId'][0])->toContain('leg 3', $aircraft->registration)
        ->and(UserTour::count())->toBe(0)
        ->and(Bid::count())->toBe(0)
        ->and($aircraft->refresh()->isHeld())->toBeFalse();
});

it('does not suggest starting without an aircraft when one is required', function (): void {
    updateSetting('operations.block_aircraft', true);
    ['user' => $pilot, 'flights' => $legs, 'aircraft' => $aircraft] = makeTour(2);
    closeLeg($legs[1]);

    expect(refusalOf(fn () => app(PlaceBid::class)->handle($legs[0], $pilot, $aircraft)))->toBe(['aircraftId' => [
        __('tours.errors.aircraft_not_on_leg', ['leg' => 2, 'aircraft' => $aircraft->registration]),
    ]]);
});

it('follows the list of the bundle for a leg without one', function (): void {
    ['user' => $pilot, 'flights' => $legs, 'aircraft' => $aircraft, 'bundle' => $bundle] = makeTour(2);
    $legs[1]->subfleets()->detach();
    $bundle->subfleets()->attach(Subfleet::factory()->create());

    expect(refusalOf(fn () => app(PlaceBid::class)->handle($legs[0], $pilot, $aircraft)))->toHaveKey('aircraftId');

    $bundle->subfleets()->attach($aircraft->subfleet_id);
    app(PlaceBid::class)->handle($legs[0], $pilot, $aircraft);

    expect(Bid::query()->pluck('aircraft_id')->all())->toBe([$aircraft->id, $aircraft->id]);
});

it('starts when every leg accepts the aircraft, wherever it is parked', function (): void {
    updateSetting('operations.only_aircraft_at_dpt_airport', true);
    ['user' => $pilot, 'flights' => $legs, 'aircraft' => $aircraft] = makeTour(3);

    app(PlaceBid::class)->handle($legs[0], $pilot, $aircraft);

    expect(Bid::query()->pluck('aircraft_id')->all())->toBe([$aircraft->id, $aircraft->id, $aircraft->id]);
});

it('checks all legs at once', function (): void {
    $resolutions = function (int $legCount): int {
        ['user' => $pilot, 'flights' => $legs, 'aircraft' => $aircraft] = makeTour($legCount);
        DB::flushQueryLog();
        DB::enableQueryLog();
        app(PlaceBid::class)->handle($legs[0], $pilot, $aircraft);
        DB::disableQueryLog();

        return collect(DB::getQueryLog())
            ->filter(fn (array $query): bool => str_contains($query['query'], 'listed_subfleets'))
            ->count();
    };

    expect($resolutions(6))->toBe($resolutions(2));
});

it('does not count a leg already filed when the aircraft changes', function (): void {
    updateSetting('operations.block_aircraft', true);
    ['user' => $pilot, 'flights' => $legs, 'aircraft' => $first, 'subfleet' => $subfleet] = makeTour(3);
    $second = Aircraft::factory()->create(['subfleet_id' => $subfleet->id, 'airport_id' => $legs[1]->dpt_airport_id]);
    app(PlaceBid::class)->handle($legs[0], $pilot, $first);
    fileTourLeg($pilot, $legs[0], $first);
    closeLeg($legs[0]);

    app(ReassignBidAircraft::class)->handle(Bid::query()->where('flight_id', $legs[2]->id)->sole(), $second);

    expect(Bid::query()->pluck('aircraft_id')->all())->toBe([$second->id, $second->id])
        ->and($second->refresh()->isHeldBy(UserTour::query()->sole()))->toBeTrue();
});

it('refuses to fill in an aircraft a later leg does not accept', function (): void {
    ['user' => $pilot, 'flights' => $legs, 'aircraft' => $aircraft] = makeTour(3);
    app(PlaceBid::class)->handle($legs[0], $pilot);
    closeLeg($legs[1]);

    $errors = refusalOf(fn () => app(PlaceBid::class)->handle($legs[0], $pilot, $aircraft));

    expect($errors)->toBe(['aircraftId' => [
        __('tours.errors.aircraft_not_on_leg', ['leg' => 2, 'aircraft' => $aircraft->registration]),
    ]])
        ->and(UserTour::query()->sole()->aircraft_id)->toBeNull()
        ->and(Bid::query()->pluck('aircraft_id')->all())->toBe([null, null, null])
        ->and($aircraft->refresh()->isHeld())->toBeFalse();
});

it('refuses to pick one again after the hold lapsed', function (): void {
    updateSetting('operations.block_aircraft', true);
    Carbon::setTestNow('2026-12-02 12:00:00');
    ['user' => $pilot, 'flights' => $legs, 'aircraft' => $aircraft] = makeTour(3);
    app(PlaceBid::class)->handle($legs[0], $pilot, $aircraft);
    Carbon::setTestNow('2026-12-20 12:00:00');
    app(ReleaseExpiredAircraftHolds::class)->handle(new CronFiveMinute());
    closeLeg($legs[2]);

    expect(refusalOf(fn () => app(PlaceBid::class)->handle($legs[0], $pilot, $aircraft)))->toHaveKey('aircraftId')
        ->and($aircraft->refresh()->isHeld())->toBeFalse();
});

it('refuses to reassign an aircraft a later leg does not accept', function (): void {
    updateSetting('operations.block_aircraft', true);
    ['user' => $pilot, 'flights' => $legs, 'aircraft' => $first] = makeTour(3);
    $second = Aircraft::factory()->create(['airport_id' => $first->airport_id]);
    $legs->take(2)->each(fn (Flight $leg) => $leg->assignedAircraft()->attach($second));
    app(PlaceBid::class)->handle($legs[0], $pilot, $first);
    $tour = UserTour::query()->sole();

    $errors = refusalOf(fn () => app(ReassignBidAircraft::class)->handle(Bid::query()->where('flight_id', $legs[0]->id)->sole(), $second));

    expect($errors)->toBe(['aircraftId' => [
        __('tours.errors.aircraft_not_on_leg', ['leg' => 3, 'aircraft' => $second->registration]),
    ]])
        ->and($tour->refresh()->aircraft_id)->toBe($first->id)
        ->and(Bid::query()->pluck('aircraft_id')->unique()->all())->toBe([$first->id])
        ->and($first->refresh()->isHeldBy($tour))->toBeTrue()
        ->and($second->refresh()->isHeld())->toBeFalse();
});

it('changes nothing with the setting off', function (): void {
    updateSetting('operations.restrict_aircraft_to_flight', false);
    ['user' => $pilot, 'flights' => $legs, 'aircraft' => $aircraft, 'subfleet' => $subfleet] = makeTour(3);
    closeLeg($legs[2]);
    $second = Aircraft::factory()->create(['subfleet_id' => $subfleet->id, 'airport_id' => $aircraft->airport_id]);

    app(PlaceBid::class)->handle($legs[0], $pilot, $aircraft);
    expect(Bid::query()->pluck('aircraft_id')->unique()->all())->toBe([$aircraft->id]);

    app(ReassignBidAircraft::class)->handle(Bid::query()->where('flight_id', $legs[0]->id)->sole(), $second);
    expect(Bid::query()->pluck('aircraft_id')->unique()->all())->toBe([$second->id]);
});

it('checks each leg when it is prefiled after a start without an aircraft', function (): void {
    ['user' => $pilot, 'flights' => $legs, 'aircraft' => $aircraft] = makeTour(3);
    closeLeg($legs[1]);
    app(PlaceBid::class)->handle($legs[0], $pilot);
    expect(Bid::count())->toBe(3);

    prefileLeg($pilot, $legs[1], $aircraft)->assertStatus(400)
        ->assertJson(['type' => config('phpvms.error_root').'/aircraft-not-on-flight']);
    expect(Pirep::count())->toBe(0);

    prefileLeg($pilot, $legs[0], $aircraft)->assertOk();
});
