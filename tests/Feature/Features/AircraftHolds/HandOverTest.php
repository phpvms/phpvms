<?php

declare(strict_types=1);

use App\Features\AircraftHolds\Actions\ForceReleaseAircraft;
use App\Features\AircraftHolds\Actions\ReleaseAircraft;
use App\Features\AircraftHolds\Enums\AircraftReleaseReason;
use App\Features\AircraftHolds\Events\AircraftHeld;
use App\Features\AircraftHolds\Events\AircraftReleased;
use App\Features\Tour\Models\UserTour;
use App\Models\Aircraft;
use App\Models\Bid;
use App\Models\Pirep;
use App\Models\Role;
use App\Models\SimBrief;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

beforeEach(function (): void {
    updateSetting('operations.block_aircraft', true);
    updateSetting('bids.expire_time', 24);
    updateSetting('simbrief.expire_hours', 6);
    Carbon::setTestNow('2026-12-02 12:00:00');
});

afterEach(function (): void {
    Carbon::setTestNow();
});

/**
 * Record $holder as the one holding the aircraft for $pilot.
 */
function holdForHandOver(Aircraft $aircraft, Model $holder, User $pilot): void
{
    DB::table('aircraft')->where('id', $aircraft->id)->update([
        'held_by_type'     => $holder->getMorphClass(),
        'held_by_id'       => (string) $holder->getKey(),
        'held_for_user_id' => $pilot->id,
        'held_until'       => null,
    ]);
}

it('passes the hold to the pilot second bid on the same aircraft', function (): void {
    $aircraft = Aircraft::factory()->create();
    $pilot = User::factory()->create();
    $first = Bid::factory()->create(['user_id' => $pilot->id, 'aircraft_id' => $aircraft->id, 'created_at' => now()->subHour()]);
    $second = Bid::factory()->create(['user_id' => $pilot->id, 'aircraft_id' => $aircraft->id, 'created_at' => now()->subMinutes(30)]);
    $third = Bid::factory()->create(['user_id' => $pilot->id, 'aircraft_id' => $aircraft->id, 'created_at' => now()->subMinutes(10)]);
    holdForHandOver($aircraft, $first, $pilot);
    Event::fake([AircraftHeld::class, AircraftReleased::class]);

    expect(app(ReleaseAircraft::class)->handle($aircraft, $first))->toBeTrue();

    $aircraft->refresh();
    expect($aircraft->held_by_type)->toBe(Bid::class)
        ->and($aircraft->held_by_id)->toBe((string) $second->id)
        ->and($aircraft->held_for_user_id)->toBe($pilot->id)
        ->and($aircraft->held_until->equalTo($second->created_at->copy()->addHours(24)))->toBeTrue();
    Event::assertDispatched(AircraftReleased::class, fn (AircraftReleased $event): bool => $event->reason === AircraftReleaseReason::Transferred);
    Event::assertDispatched(AircraftHeld::class);
    Event::assertNotDispatched(AircraftReleased::class, fn (AircraftReleased $event): bool => $event->reason === AircraftReleaseReason::Released);
    expect($third->fresh()->aircraft_id)->toBe($aircraft->id);
});

it('hands a cancelled PIREP hold back to its bid', function (): void {
    $aircraft = Aircraft::factory()->create();
    $pilot = User::factory()->create();
    $bid = Bid::factory()->create(['user_id' => $pilot->id, 'aircraft_id' => $aircraft->id]);
    $pirep = Pirep::factory()->create(['user_id' => $pilot->id, 'aircraft_id' => $aircraft->id]);
    holdForHandOver($aircraft, $pirep, $pilot);

    expect(app(ReleaseAircraft::class)->handle($aircraft, $pirep))->toBeTrue();

    $aircraft->refresh();
    expect($aircraft->held_by_type)->toBe(Bid::class)
        ->and($aircraft->held_by_id)->toBe((string) $bid->id);
});

it('falls back to the oldest unused flight plan when there is no other bid', function (): void {
    $aircraft = Aircraft::factory()->create();
    $pilot = User::factory()->create();
    $bid = Bid::factory()->create(['user_id' => $pilot->id, 'aircraft_id' => $aircraft->id]);
    SimBrief::factory()->create(['id' => 'used1', 'user_id' => $pilot->id, 'aircraft_id' => $aircraft->id, 'pirep_id' => Pirep::factory()->create()->id]);
    $plan = SimBrief::factory()->create(['id' => 'plan1', 'user_id' => $pilot->id, 'aircraft_id' => $aircraft->id]);
    holdForHandOver($aircraft, $bid, $pilot);

    app(ReleaseAircraft::class)->handle($aircraft, $bid);

    $aircraft->refresh();
    expect($aircraft->held_by_type)->toBe(SimBrief::class)
        ->and($aircraft->held_by_id)->toBe('plan1')
        ->and($aircraft->held_until->equalTo($plan->created_at->copy()->addHours(6)))->toBeTrue();
});

it('frees the aircraft when the pilot has nothing else on it', function (): void {
    $aircraft = Aircraft::factory()->create();
    $pilot = User::factory()->create();
    $bid = Bid::factory()->create(['user_id' => $pilot->id, 'aircraft_id' => $aircraft->id]);
    Bid::factory()->create(['user_id' => $pilot->id, 'aircraft_id' => null]);
    holdForHandOver($aircraft, $bid, $pilot);

    expect(app(ReleaseAircraft::class)->handle($aircraft, $bid))->toBeTrue();

    expect($aircraft->fresh()->isHeld())->toBeFalse();
});

it('never hands over to another pilot', function (): void {
    $aircraft = Aircraft::factory()->create();
    $pilot = User::factory()->create();
    $bid = Bid::factory()->create(['user_id' => $pilot->id, 'aircraft_id' => $aircraft->id]);
    Bid::factory()->create(['user_id' => User::factory()->create()->id, 'aircraft_id' => $aircraft->id]);
    holdForHandOver($aircraft, $bid, $pilot);

    app(ReleaseAircraft::class)->handle($aircraft, $bid);

    expect($aircraft->fresh()->isHeld())->toBeFalse();
});

it('skips a candidate whose own hold has already lapsed', function (): void {
    $aircraft = Aircraft::factory()->create();
    $pilot = User::factory()->create();
    $bid = Bid::factory()->create(['user_id' => $pilot->id, 'aircraft_id' => $aircraft->id]);
    Bid::factory()->create(['user_id' => $pilot->id, 'aircraft_id' => $aircraft->id, 'created_at' => now()->subHours(30)]);
    holdForHandOver($aircraft, $bid, $pilot);

    app(ReleaseAircraft::class)->handle($aircraft, $bid);

    expect($aircraft->fresh()->isHeld())->toBeFalse();
});

it('does not hand a tour hold to the bids of the run being released', function (): void {
    $aircraft = Aircraft::factory()->create();
    $pilot = User::factory()->create();
    $run = UserTour::factory()->create(['user_id' => $pilot->id, 'aircraft_id' => $aircraft->id]);
    Bid::factory()->create(['user_id' => $pilot->id, 'aircraft_id' => $aircraft->id, 'user_tour_id' => $run->id]);
    $other = Bid::factory()->create(['user_id' => $pilot->id, 'aircraft_id' => $aircraft->id]);
    holdForHandOver($aircraft, $run, $pilot);

    app(ReleaseAircraft::class)->handle($aircraft, $run);

    expect($aircraft->fresh()->held_by_id)->toBe((string) $other->id);
});

it('does not hand over when the hold is force released', function (): void {
    $aircraft = Aircraft::factory()->create();
    $pilot = User::factory()->create();
    $bid = Bid::factory()->create(['user_id' => $pilot->id, 'aircraft_id' => $aircraft->id]);
    Bid::factory()->create(['user_id' => $pilot->id, 'aircraft_id' => $aircraft->id]);
    holdForHandOver($aircraft, $bid, $pilot);

    Role::firstOrCreate(['name' => Role::superAdminName(), 'guard_name' => 'web']);
    app(ForceReleaseAircraft::class)->handle($aircraft, createAdminUser());

    expect($aircraft->fresh()->isHeld())->toBeFalse();
});
