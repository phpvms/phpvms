<?php

declare(strict_types=1);

require_once __DIR__.'/Support.php';

use App\Cron\FiveMinute\ReleaseExpiredAircraftHolds;
use App\Events\CronFiveMinute;
use App\Features\AircraftHolds\Actions\HoldAircraft;
use App\Features\Bids\Actions\PlaceBid;
use App\Features\Ofp\Livewire\AircraftSelection;
use App\Features\Tour\Models\UserTour;
use App\Models\Aircraft;
use App\Models\Bid;
use App\Models\Flight;
use App\Models\Pirep;
use App\Models\SimBrief;
use App\Models\SimBriefAttempt;
use App\Models\Subfleet;
use App\Models\User;
use Igaster\LaravelTheme\Facades\Theme;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

/**
 * Planning one leg of a tour whose run has no aircraft.
 */
beforeEach(function (): void {
    $this->withoutVite();
    airsideOfpFixture();
    tourSettingsBaseline();
    updateSetting('operations.restrict_aircraft_to_flight', true);
});

afterEach(function (): void {
    Carbon::setTestNow();
});

/**
 * A tour of three legs. The first accepts one aircraft, the others another.
 *
 * @return array{pilot: User, legs: Collection<int, Flight>, first: Aircraft, other: Aircraft}
 */
function tourWithoutCommonAircraft(): array
{
    ['user' => $pilot, 'flights' => $legs, 'aircraft' => $first] = makeTour(3);
    $subfleet = Subfleet::factory()->create(['airline_id' => $pilot->airline_id]);
    $other = Aircraft::factory()->create(['subfleet_id' => $subfleet->id, 'airport_id' => $legs[1]->dpt_airport_id]);
    $legs->skip(1)->each(fn (Flight $leg) => $leg->subfleets()->sync([$subfleet->id]));
    test()->actingAs($pilot);

    return ['pilot' => $pilot, 'legs' => $legs, 'first' => $first, 'other' => $other];
}

function chooseForLeg(Flight $leg, Aircraft $aircraft): Testable
{
    return Livewire::test(AircraftSelection::class, [
        'flightId' => $leg->id,
        'bidId'    => Bid::query()->where('flight_id', $leg->id)->sole()->id,
    ])->call('chooseAircraft', $aircraft->id);
}

function planningWith(Flight $leg, Aircraft $aircraft): string
{
    return route('frontend.ofp.planning', ['flight_id' => $leg->id, 'aircraft_id' => $aircraft->id]);
}

/**
 * SimBrief finishes the plan of the only attempt.
 */
function generateOfp(): SimBrief
{
    Storage::fake();
    Http::fake(['*simbrief.com/*' => Http::response(readDataFile('simbrief/briefing.json'), 200, ['Content-Type' => 'application/json'])]);
    test()->post(route('frontend.ofp.attempt.poll', SimBriefAttempt::query()->sole()->static_id))->assertOk();

    return SimBrief::query()->sole();
}

function prefileWithOfp(User $pilot, Flight $leg, SimBrief $ofp): Pirep
{
    apiAs($pilot);
    test()->post('/api/pireps/prefile', [
        'airline_id'     => $leg->airline_id,
        'aircraft_id'    => $ofp->aircraft_id,
        'flight_id'      => $leg->id,
        'flight_number'  => $leg->flight_number,
        'dpt_airport_id' => $leg->dpt_airport_id,
        'arr_airport_id' => $leg->arr_airport_id,
        'simbrief_id'    => $ofp->id,
        'source_name'    => 'pest',
    ])->assertOk();

    return Pirep::query()->sole();
}

function expectRunWithoutAircraft(Aircraft ...$aircraft): void
{
    expect(UserTour::query()->sole()->aircraft_id)->toBeNull()
        ->and(Bid::query()->pluck('aircraft_id')->filter()->all())->toBe([]);

    foreach ($aircraft as $one) {
        expect($one->refresh()->isHeld())->toBeFalse();
    }
}

it('plans, generates and prefiles a leg with an aircraft the other legs refuse', function (): void {
    ['pilot' => $pilot, 'legs' => $legs, 'first' => $first] = tourWithoutCommonAircraft();
    app(PlaceBid::class)->handle($legs[0], $pilot);
    $bid = Bid::query()->where('flight_id', $legs[0]->id)->sole();

    // No aircraft on the bid yet, so the page asks for one.
    $this->get(route('frontend.ofp.planning', ['bid_id' => $bid->id]))->assertOk()->assertSee(__('airside.ofp.aircraft_assignment'));

    chooseForLeg($legs[0], $first)->assertSet('failure', null)->assertRedirect(planningWith($legs[0], $first));
    expectRunWithoutAircraft($first);

    $this->get(planningWith($legs[0], $first))->assertOk()->assertSee($first->registration);
    $attempt = SimBriefAttempt::query()->sole();
    expect($attempt->flight_id)->toBe($legs[0]->id)->and($attempt->aircraft_id)->toBe($first->id);

    $ofp = generateOfp();
    expect($ofp->flight_id)->toBe($legs[0]->id)->and($ofp->aircraft_id)->toBe($first->id);
    expectRunWithoutAircraft($first);

    // The links by the bid find the plan too.
    $this->get(route('frontend.ofp.planning', ['bid_id' => $bid->id]))->assertRedirect(route('frontend.ofp.briefing', $ofp->id));
    $this->get(route('frontend.ofp.briefing', $ofp->id))->assertOk()->assertSee($first->registration);

    $pirep = prefileWithOfp($pilot, $legs[0], $ofp);
    expect($pirep->aircraft_id)->toBe($first->id)
        ->and($pirep->flight_id)->toBe($legs[0]->id)
        ->and($ofp->refresh()->pirep_id)->toBe($pirep->id)
        ->and(UserTour::query()->sole()->pirep_id)->toBe($pirep->id);
});

it('plans a later leg with an aircraft the current leg refuses', function (bool $restricted): void {
    updateSetting('operations.restrict_aircraft_to_flight', $restricted);
    ['pilot' => $pilot, 'legs' => $legs, 'other' => $other] = tourWithoutCommonAircraft();
    app(PlaceBid::class)->handle($legs[0], $pilot);

    chooseForLeg($legs[1], $other)->assertRedirect(planningWith($legs[1], $other));
    expectRunWithoutAircraft($other);
})->with(['restricted' => true, 'not restricted' => false]);

it('plans a leg after the hold lapsed', function (): void {
    updateSetting('operations.block_aircraft', true);
    Carbon::setTestNow('2026-12-02 12:00:00');
    ['pilot' => $pilot, 'legs' => $legs, 'first' => $first, 'other' => $other] = tourWithoutCommonAircraft();
    $legs->skip(1)->each(fn (Flight $leg) => $leg->assignedAircraft()->attach($first));
    app(PlaceBid::class)->handle($legs[0], $pilot, $first);
    Carbon::setTestNow('2026-12-20 12:00:00');
    app(ReleaseExpiredAircraftHolds::class)->handle(new CronFiveMinute());
    $legs->skip(1)->each(fn (Flight $leg) => $leg->assignedAircraft()->detach());

    chooseForLeg($legs[0], $first)->assertRedirect(planningWith($legs[0], $first));
    expectRunWithoutAircraft($first, $other);
    $this->get(planningWith($legs[0], $first))->assertOk()->assertSee($first->registration);

    // From here the plan holds the aircraft, then the flight, as without a bid.
    $ofp = generateOfp();
    expect($first->refresh()->isHeldBy($ofp))->toBeTrue()
        ->and(UserTour::query()->sole()->aircraft_id)->toBeNull();
    $pirep = prefileWithOfp($pilot, $legs[0], $ofp);
    expect($first->refresh()->isHeldBy($pirep))->toBeTrue();
});

it('still puts an aircraft every leg accepts on the run', function (): void {
    updateSetting('operations.block_aircraft', true);
    Carbon::setTestNow('2026-12-02 12:00:00');
    ['user' => $pilot, 'flights' => $legs, 'aircraft' => $aircraft] = makeTour(2);
    $this->actingAs($pilot);
    app(PlaceBid::class)->handle($legs[0], $pilot, $aircraft);
    Carbon::setTestNow('2026-12-20 12:00:00');
    app(ReleaseExpiredAircraftHolds::class)->handle(new CronFiveMinute());
    expectRunWithoutAircraft($aircraft);

    chooseForLeg($legs[0], $aircraft)->assertRedirect(route('frontend.ofp.planning', [
        'bid_id' => Bid::query()->where('flight_id', $legs[0]->id)->sole()->id,
    ]));

    expect(Bid::query()->pluck('aircraft_id')->all())->toBe([$aircraft->id, $aircraft->id])
        ->and($aircraft->refresh()->isHeldBy(UserTour::query()->sole()))->toBeTrue();
});

it('still shows the other refusals', function (): void {
    ['pilot' => $pilot, 'legs' => $legs, 'first' => $first, 'other' => $other] = tourWithoutCommonAircraft();
    app(PlaceBid::class)->handle($legs[0], $pilot);

    chooseForLeg($legs[0], $other)->assertNoRedirect()->assertSet('failure', __('bids.aircraft_ineligible'));

    // Another pilot takes it after the list was read, as the bid starts locking.
    updateSetting('operations.block_aircraft', true);
    $rival = User::factory()->create();
    $rivalBid = Bid::factory()->create(['user_id' => $rival->id, 'flight_id' => Flight::factory()->create()->id]);
    $level = DB::transactionLevel();
    $taken = false;
    DB::beforeExecuting(function () use (&$taken, $level, $first, $rivalBid, $rival): void {
        if (!$taken && DB::transactionLevel() > $level) {
            $taken = true;
            app(HoldAircraft::class)->handle($first, $rivalBid, $rival);
        }
    });

    $page = chooseForLeg($legs[0], $first)->assertNoRedirect();
    expect($taken)->toBeTrue()
        ->and($page->get('failure'))->not->toBeEmpty()->not->toContain('leg');
});

it('asks for the aircraft and plans with it under seven', function (): void {
    ['pilot' => $pilot, 'legs' => $legs, 'first' => $first] = tourWithoutCommonAircraft();
    $pilot->update(['simbrief_username' => 'pilot']);
    app(PlaceBid::class)->handle($legs[0], $pilot);
    updateSetting('general.theme', 'seven');
    Theme::set('seven');

    $this->get(route('frontend.simbrief.generate', ['flight_id' => $legs[0]->id]))
        ->assertOk()->assertViewIs('flights.simbrief_aircraft')->assertSee($first->registration);
    $this->get(route('frontend.simbrief.generate', ['flight_id' => $legs[0]->id, 'aircraft_id' => $first->id]))
        ->assertOk()->assertViewIs('flights.simbrief_form');
    expectRunWithoutAircraft($first);
});
