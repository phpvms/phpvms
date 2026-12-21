<?php

declare(strict_types=1);

use App\Cron\FiveMinute\ReleaseExpiredAircraftHolds;
use App\Events\CronFiveMinute;
use App\Features\AircraftHolds\Enums\AircraftReleaseReason;
use App\Features\AircraftHolds\Events\AircraftReleased;
use App\Features\AircraftHolds\Support\HoldWriter;
use App\Features\Tour\Enums\TourStatus;
use App\Features\Tour\Models\UserTour;
use App\Models\Aircraft;
use App\Models\Bid;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

beforeEach(function (): void {
    updateSetting('operations.block_aircraft', true);
    Carbon::setTestNow('2026-12-02 12:00:00');
});

afterEach(function (): void {
    Carbon::setTestNow();
});

/**
 * Write hold columns straight to the row, as another process would.
 *
 * @param array<string, mixed> $hold
 */
function setHold(Aircraft $aircraft, array $hold): void
{
    DB::table('aircraft')->where('id', $aircraft->id)->update(array_merge([
        'held_by_type'     => null,
        'held_by_id'       => null,
        'held_for_user_id' => null,
        'held_until'       => null,
    ], $hold));
}

it('clears the pilot bids and tour when a hold is overridden', function (): void {
    $aircraft = Aircraft::factory()->create();
    $pilot = User::factory()->create();
    $run = UserTour::factory()->create(['user_id' => $pilot->id, 'aircraft_id' => $aircraft->id]);
    $bids = Bid::factory()->count(2)->create(['user_id' => $pilot->id, 'aircraft_id' => $aircraft->id]);

    event(new AircraftReleased($aircraft, UserTour::class, (string) $run->id, $pilot->id, AircraftReleaseReason::Overridden));

    foreach ($bids as $bid) {
        $fresh = $bid->fresh();
        expect($fresh->aircraft_id)->toBeNull()
            ->and($fresh->aircraft_released_at)->not->toBeNull();
    }

    expect($run->fresh()->aircraft_id)->toBeNull();
});

it('clears the pilot bids when a hold expires', function (): void {
    $aircraft = Aircraft::factory()->create();
    $pilot = User::factory()->create();
    $bid = Bid::factory()->create(['user_id' => $pilot->id, 'aircraft_id' => $aircraft->id]);

    event(new AircraftReleased($aircraft, Bid::class, (string) $bid->id, $pilot->id, AircraftReleaseReason::Expired));

    expect($bid->fresh()->aircraft_id)->toBeNull();
});

it('leaves bids alone on a normal release or transfer', function (AircraftReleaseReason $reason): void {
    $aircraft = Aircraft::factory()->create();
    $pilot = User::factory()->create();
    $run = UserTour::factory()->create(['user_id' => $pilot->id, 'aircraft_id' => $aircraft->id]);
    $bid = Bid::factory()->create(['user_id' => $pilot->id, 'aircraft_id' => $aircraft->id]);

    event(new AircraftReleased($aircraft, Bid::class, (string) $bid->id, $pilot->id, $reason));

    expect($bid->fresh()->aircraft_id)->toBe($aircraft->id)
        ->and($bid->fresh()->aircraft_released_at)->toBeNull()
        ->and($run->fresh()->aircraft_id)->toBe($aircraft->id);
})->with([AircraftReleaseReason::Released, AircraftReleaseReason::Transferred]);

it('leaves bids alone when no pilot is named', function (): void {
    $aircraft = Aircraft::factory()->create();
    $bid = Bid::factory()->create(['aircraft_id' => $aircraft->id]);

    event(new AircraftReleased($aircraft, Bid::class, (string) $bid->id, null, AircraftReleaseReason::Expired));

    expect($bid->fresh()->aircraft_id)->toBe($aircraft->id);
});

it('does not touch other pilots bids or tours', function (): void {
    $aircraft = Aircraft::factory()->create();
    [$pilot, $other] = User::factory()->count(2)->create();
    $otherBid = Bid::factory()->create(['user_id' => $other->id, 'aircraft_id' => $aircraft->id]);
    $otherRun = UserTour::factory()->create(['user_id' => $other->id, 'aircraft_id' => $aircraft->id]);
    $doneRun = UserTour::factory()->completed()->create(['user_id' => $pilot->id, 'aircraft_id' => $aircraft->id]);
    $otherAircraftBid = Bid::factory()->create(['user_id' => $pilot->id]);

    event(new AircraftReleased($aircraft, Bid::class, '1', $pilot->id, AircraftReleaseReason::Overridden));

    expect($otherBid->fresh()->aircraft_id)->toBe($aircraft->id)
        ->and($otherRun->fresh()->aircraft_id)->toBe($aircraft->id)
        ->and($doneRun->fresh()->aircraft_id)->toBe($aircraft->id)
        ->and($doneRun->fresh()->status)->toBe(TourStatus::Completed)
        ->and($otherAircraftBid->fresh()->aircraft_id)->not->toBeNull();
});

it('does not clear bids when the same pilot holds the aircraft again', function (): void {
    $aircraft = Aircraft::factory()->create();
    $pilot = User::factory()->create();
    $bid = Bid::factory()->create(['user_id' => $pilot->id, 'aircraft_id' => $aircraft->id]);
    setHold($aircraft, [
        'held_by_type'     => Bid::class,
        'held_by_id'       => (string) $bid->id,
        'held_for_user_id' => $pilot->id,
        'held_until'       => '2026-12-02 13:00:00',
    ]);

    event(new AircraftReleased($aircraft, Bid::class, 'old', $pilot->id, AircraftReleaseReason::Expired));

    expect($bid->fresh()->aircraft_id)->toBe($aircraft->id);
});

it('sweeps expired holds and fires AircraftReleased(expired)', function (): void {
    Event::fake([AircraftReleased::class]);
    $pilot = User::factory()->create();
    $expired = Aircraft::factory()->create();
    $live = Aircraft::factory()->create();
    $open = Aircraft::factory()->create();
    setHold($expired, ['held_by_type' => Bid::class, 'held_by_id' => '7', 'held_for_user_id' => $pilot->id, 'held_until' => '2026-12-02 11:59:00']);
    setHold($live, ['held_by_type' => Bid::class, 'held_by_id' => '8', 'held_for_user_id' => $pilot->id, 'held_until' => '2026-12-02 12:30:00']);

    app(ReleaseExpiredAircraftHolds::class)->handle(new CronFiveMinute());

    $fresh = $expired->fresh();
    expect($fresh->held_by_type)->toBeNull()
        ->and($fresh->held_by_id)->toBeNull()
        ->and($fresh->held_for_user_id)->toBeNull()
        ->and($fresh->held_until)->toBeNull()
        ->and($live->fresh()->held_by_type)->toBe(Bid::class)
        ->and($open->fresh()->held_by_type)->toBeNull();

    Event::assertDispatchedTimes(AircraftReleased::class, 1);
    Event::assertDispatched(AircraftReleased::class, fn (AircraftReleased $event): bool => $event->aircraft->is($expired)
        && $event->holderType === Bid::class
        && $event->holderId === '7'
        && $event->forUserId === $pilot->id
        && $event->reason === AircraftReleaseReason::Expired);
});

it('clears the bids of the pilot whose hold the sweep expires', function (): void {
    $aircraft = Aircraft::factory()->create();
    $pilot = User::factory()->create();
    $bid = Bid::factory()->create(['user_id' => $pilot->id, 'aircraft_id' => $aircraft->id]);
    setHold($aircraft, ['held_by_type' => Bid::class, 'held_by_id' => (string) $bid->id, 'held_for_user_id' => $pilot->id, 'held_until' => '2026-12-02 11:00:00']);

    app(ReleaseExpiredAircraftHolds::class)->handle(new CronFiveMinute());

    expect($bid->fresh()->aircraft_id)->toBeNull()
        ->and($bid->fresh()->aircraft_released_at)->not->toBeNull();
});

it('leaves bids and tours alone when a hold ends while blocking is off', function (): void {
    updateSetting('operations.block_aircraft', false);
    $aircraft = Aircraft::factory()->create();
    $pilot = User::factory()->create();
    $run = UserTour::factory()->create(['user_id' => $pilot->id, 'aircraft_id' => $aircraft->id]);
    $bid = Bid::factory()->create(['user_id' => $pilot->id, 'aircraft_id' => $aircraft->id]);

    event(new AircraftReleased($aircraft, UserTour::class, (string) $run->id, $pilot->id, AircraftReleaseReason::Overridden));

    expect($bid->fresh()->aircraft_id)->toBe($aircraft->id)
        ->and($bid->fresh()->aircraft_released_at)->toBeNull()
        ->and($run->fresh()->aircraft_id)->toBe($aircraft->id);
});

it('sweeps nothing while blocking is off', function (): void {
    updateSetting('operations.block_aircraft', false);
    Event::fake([AircraftReleased::class]);
    $aircraft = Aircraft::factory()->create();
    $pilot = User::factory()->create();
    $bid = Bid::factory()->create(['user_id' => $pilot->id, 'aircraft_id' => $aircraft->id]);
    setHold($aircraft, ['held_by_type' => Bid::class, 'held_by_id' => (string) $bid->id, 'held_for_user_id' => $pilot->id, 'held_until' => '2026-12-02 11:00:00']);

    app(ReleaseExpiredAircraftHolds::class)->handle(new CronFiveMinute());

    expect($aircraft->fresh()->held_by_type)->toBe(Bid::class)
        ->and($bid->fresh()->aircraft_id)->toBe($aircraft->id);
    Event::assertNotDispatched(AircraftReleased::class);
});

it('sweeps every expired hold past a chunk boundary', function (): void {
    Event::fake([AircraftReleased::class]);
    $pilot = User::factory()->create();
    $aircraft = Aircraft::factory()->count(5)->create();
    $aircraft->each(fn (Aircraft $a) => setHold($a, ['held_by_type' => Bid::class, 'held_by_id' => '7', 'held_for_user_id' => $pilot->id, 'held_until' => '2026-12-02 11:00:00']));

    app()->make(ReleaseExpiredAircraftHolds::class, ['chunkSize' => 2])->handle(new CronFiveMinute());

    expect(Aircraft::query()->whereKey($aircraft->modelKeys())->whereNotNull('held_by_type')->count())->toBe(0);
    Event::assertDispatchedTimes(AircraftReleased::class, 5);
});

it('does not clear a hold renewed between the select and the update', function (): void {
    $aircraft = Aircraft::factory()->create();
    setHold($aircraft, ['held_by_type' => Bid::class, 'held_by_id' => '7', 'held_until' => '2026-12-02 11:00:00']);

    $snapshot = Aircraft::query()->whereKey($aircraft->id)->firstOrFail();
    $expected = Arr::only($snapshot->getRawOriginal(), HoldWriter::COLUMNS);

    DB::table('aircraft')->where('id', $aircraft->id)->update(['held_until' => '2026-12-02 13:00:00']);

    $cleared = app(HoldWriter::class)->compareAndSet($snapshot, $expected, array_fill_keys(HoldWriter::COLUMNS, null));

    expect($cleared)->toBeFalse()
        ->and($aircraft->fresh()->held_by_type)->toBe(Bid::class);
});

it('passes an expired hold to the pilot next bid on the aircraft', function (): void {
    $aircraft = Aircraft::factory()->create();
    $pilot = User::factory()->create();
    $lapsed = Bid::factory()->create(['user_id' => $pilot->id, 'aircraft_id' => $aircraft->id]);
    $next = Bid::factory()->create(['user_id' => $pilot->id, 'aircraft_id' => $aircraft->id]);
    setHold($aircraft, [
        'held_by_type'     => Bid::class,
        'held_by_id'       => (string) $lapsed->id,
        'held_for_user_id' => $pilot->id,
        'held_until'       => Carbon::now('UTC')->subMinute(),
    ]);

    app(ReleaseExpiredAircraftHolds::class)->handle(new CronFiveMinute());

    expect($aircraft->refresh()->isHeldBy($next))->toBeTrue()
        ->and($next->fresh()->aircraft_id)->toBe($aircraft->id);
});
