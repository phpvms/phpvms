<?php

declare(strict_types=1);

use App\Exceptions\BidExistsForAircraft;
use App\Features\AircraftHolds\Actions\ForceReleaseAircraft;
use App\Features\AircraftHolds\Actions\HoldAircraft;
use App\Features\AircraftHolds\Actions\ReleaseAircraft;
use App\Features\AircraftHolds\Actions\RenewAircraftHold;
use App\Features\AircraftHolds\Actions\TransferAircraftHold;
use App\Features\AircraftHolds\Enums\AircraftReleaseReason;
use App\Features\AircraftHolds\Events\AircraftHeld;
use App\Features\AircraftHolds\Events\AircraftReleased;
use App\Features\AircraftHolds\Exceptions\AircraftAlreadyHeld;
use App\Features\AircraftHolds\Support\HoldWriter;
use App\Features\Tour\Models\UserTour;
use App\Models\Aircraft;
use App\Models\Bid;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Database\Events\QueryExecuted;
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
function writeHold(Aircraft $aircraft, array $hold): void
{
    DB::table('aircraft')->where('id', $aircraft->id)->update(array_merge([
        'held_by_type'     => null,
        'held_by_id'       => null,
        'held_for_user_id' => null,
        'held_until'       => null,
    ], $hold));
}

/**
 * Run $interleave once, right after the action first reads the aircraft row.
 */
function interleaveAfterFirstRead(Closure $interleave): void
{
    $done = false;

    DB::listen(function (QueryExecuted $query) use (&$done, $interleave): void {
        if ($done || !str_starts_with(strtolower($query->sql), 'select') || !str_contains($query->sql, 'aircraft')) {
            return;
        }

        $done = true;
        $interleave();
    });
}

it('takes a free aircraft and fires AircraftHeld after commit', function (): void {
    Event::fake([AircraftHeld::class, AircraftReleased::class]);
    $aircraft = Aircraft::factory()->create();
    $bid = Bid::factory()->create();
    $pilot = User::factory()->create();
    $until = Carbon::now('UTC')->addDay();

    expect(app(HoldAircraft::class)->handle($aircraft, $bid, $pilot, $until))->toBeTrue();

    $fresh = $aircraft->fresh();
    expect($fresh->held_by_type)->toBe(Bid::class)
        ->and($fresh->held_by_id)->toBe((string) $bid->id)
        ->and($fresh->held_for_user_id)->toBe($pilot->id)
        ->and($fresh->held_until->equalTo($until))->toBeTrue()
        ->and($aircraft->isHeldBy($bid))->toBeTrue()
        ->and(new AircraftHeld($aircraft, Bid::class, '1', null, null))->toBeInstanceOf(ShouldDispatchAfterCommit::class);

    Event::assertDispatched(AircraftHeld::class, fn (AircraftHeld $event): bool => $event->holderType === Bid::class
        && $event->holderId === (string) $bid->id
        && $event->forUserId === $pilot->id
        && $event->until?->equalTo($until) === true);
    Event::assertNotDispatched(AircraftReleased::class);
});

it('is idempotent for the same holder and updates forUser and until', function (): void {
    Event::fake([AircraftReleased::class]);
    $aircraft = Aircraft::factory()->create();
    $bid = Bid::factory()->create();
    $first = User::factory()->create();
    $second = User::factory()->create();
    $hold = app(HoldAircraft::class);

    $hold->handle($aircraft, $bid, $first, Carbon::now('UTC')->addHour());

    expect($hold->handle($aircraft, $bid, $second))->toBeTrue();

    $fresh = $aircraft->fresh();
    expect($fresh->held_by_id)->toBe((string) $bid->id)
        ->and($fresh->held_for_user_id)->toBe($second->id)
        ->and($fresh->held_until)->toBeNull();

    Event::assertNotDispatched(AircraftReleased::class);
});

it('refuses a second holder for a different pilot', function (): void {
    $aircraft = Aircraft::factory()->create();
    [$bidA, $bidB] = Bid::factory()->count(2)->create();
    $p1 = User::factory()->create();
    $p2 = User::factory()->create();
    $hold = app(HoldAircraft::class);
    $hold->handle($aircraft, $bidA, $p1);

    expect(fn () => $hold->handle($aircraft, $bidB, $p2))
        ->toThrow(AircraftAlreadyHeld::class, 'This aircraft is held by '.$bidA->aircraftHoldLabel());

    $fresh = $aircraft->fresh();
    expect($fresh->held_by_id)->toBe((string) $bidA->id)
        ->and($fresh->held_for_user_id)->toBe($p1->id);
});

it('refuses a holder with no pilot when another holder has it', function (): void {
    $aircraft = Aircraft::factory()->create();
    [$bidA, $bidB] = Bid::factory()->count(2)->create();
    app(HoldAircraft::class)->handle($aircraft, $bidA);

    expect(fn () => app(HoldAircraft::class)->handle($aircraft, $bidB))->toThrow(AircraftAlreadyHeld::class);
});

it('lets a new holder take over a hold lent to the same pilot', function (): void {
    Event::fake([AircraftHeld::class, AircraftReleased::class]);
    $aircraft = Aircraft::factory()->create();
    $p1 = User::factory()->create();
    $tourRun = UserTour::factory()->create(['user_id' => $p1->id]);
    $bid = Bid::factory()->create(['user_id' => $p1->id]);
    $hold = app(HoldAircraft::class);
    $hold->handle($aircraft, $tourRun, $p1);

    expect($hold->handle($aircraft, $bid, $p1))->toBeTrue()
        ->and($aircraft->fresh()->held_by_type)->toBe(Bid::class);

    Event::assertDispatched(AircraftReleased::class, fn (AircraftReleased $event): bool => $event->holderType === UserTour::class
        && $event->holderId === (string) $tourRun->id
        && $event->forUserId === $p1->id
        && $event->reason === AircraftReleaseReason::Transferred);
});

it('takes over an expired hold', function (): void {
    Event::fake([AircraftReleased::class]);
    $aircraft = Aircraft::factory()->create();
    $p1 = User::factory()->create();
    $p2 = User::factory()->create();
    $bid = Bid::factory()->create();
    writeHold($aircraft, [
        'held_by_type'     => Bid::class,
        'held_by_id'       => '999',
        'held_for_user_id' => $p1->id,
        'held_until'       => '2026-12-02 11:59:59',
    ]);

    expect(app(HoldAircraft::class)->handle($aircraft, $bid, $p2))->toBeTrue()
        ->and($aircraft->fresh()->held_for_user_id)->toBe($p2->id);

    Event::assertDispatched(AircraftReleased::class, fn (AircraftReleased $event): bool => $event->holderId === '999'
        && $event->reason === AircraftReleaseReason::Expired);
});

it('returns false and writes nothing when blocking is off', function (): void {
    Event::fake([AircraftHeld::class]);
    updateSetting('operations.block_aircraft', false);
    $aircraft = Aircraft::factory()->create();

    expect(app(HoldAircraft::class)->handle($aircraft, Bid::factory()->create(), User::factory()->create()))->toBeFalse()
        ->and($aircraft->fresh()->held_by_type)->toBeNull();

    Event::assertNotDispatched(AircraftHeld::class);
});

it('loses the race when the row changed after it was read', function (): void {
    Event::fake([AircraftHeld::class]);
    $aircraft = Aircraft::factory()->create();
    $stale = Aircraft::query()->find($aircraft->id);
    $bid = Bid::factory()->create();
    $p1 = User::factory()->create();
    $p2 = User::factory()->create();

    interleaveAfterFirstRead(function () use ($aircraft, $p1): void {
        writeHold($aircraft, ['held_by_type' => Bid::class, 'held_by_id' => '555', 'held_for_user_id' => $p1->id]);
    });

    expect(fn () => app(HoldAircraft::class)->handle($stale, $bid, $p2))
        ->toThrow(AircraftAlreadyHeld::class, 'This aircraft is held by Bid #555');

    expect($aircraft->fresh()->held_by_id)->toBe('555');
    Event::assertNotDispatched(AircraftHeld::class);
});

it('retries once when the row changed but is still free', function (): void {
    $aircraft = Aircraft::factory()->create();
    $bid = Bid::factory()->create();
    writeHold($aircraft, ['held_by_type' => Bid::class, 'held_by_id' => '1', 'held_until' => '2026-12-02 10:00:00']);

    interleaveAfterFirstRead(function () use ($aircraft): void {
        writeHold($aircraft, ['held_by_type' => Bid::class, 'held_by_id' => '2', 'held_until' => '2026-12-02 11:00:00']);
    });

    expect(app(HoldAircraft::class)->handle($aircraft, $bid))->toBeTrue()
        ->and($aircraft->fresh()->held_by_id)->toBe((string) $bid->id);
});

it('compares and sets against the stored values only', function (): void {
    $aircraft = Aircraft::factory()->create();
    writeHold($aircraft, ['held_by_type' => Bid::class, 'held_by_id' => '1', 'held_until' => '2026-12-02 13:00:00']);
    $raw = (array) DB::table('aircraft')->where('id', $aircraft->id)->first(['held_by_type', 'held_by_id', 'held_until']);
    $writer = app(HoldWriter::class);

    expect($writer->compareAndSet($aircraft, [...$raw, 'held_until' => null], ['held_by_id' => '2']))->toBeFalse()
        ->and($writer->compareAndSet($aircraft, [...$raw, 'held_by_id' => '3'], ['held_by_id' => '2']))->toBeFalse()
        ->and($aircraft->fresh()->held_by_id)->toBe('1')
        ->and($writer->compareAndSet($aircraft, $raw, ['held_by_id' => '2']))->toBeTrue()
        ->and($aircraft->fresh()->held_by_id)->toBe('2');
});

it('reports a missed write as lost even when the row returns to the expected values', function (): void {
    $aircraft = Aircraft::factory()->create();
    $expected = ['held_by_type' => null, 'held_by_id' => null, 'held_until' => null];
    writeHold($aircraft, ['held_by_type' => Bid::class, 'held_by_id' => '7']);
    $reset = false;

    DB::listen(function (QueryExecuted $query) use (&$reset, $aircraft): void {
        if ($reset || !str_starts_with(strtolower($query->sql), 'update')) {
            return;
        }

        $reset = true;
        writeHold($aircraft, []);
    });

    expect(app(HoldWriter::class)->compareAndSet($aircraft, $expected, ['held_by_type' => Bid::class, 'held_by_id' => '8']))->toBeFalse()
        ->and($reset)->toBeTrue()
        ->and($aircraft->fresh()->held_by_type)->toBeNull()
        ->and($aircraft->held_by_id)->toBeNull();
});

it('confirms a write of the values already stored against the current row', function (): void {
    $aircraft = Aircraft::factory()->create();
    writeHold($aircraft, ['held_by_type' => Bid::class, 'held_by_id' => '1', 'held_for_user_id' => 5, 'held_until' => '2026-12-02 13:00:00']);
    $raw = (array) DB::table('aircraft')->where('id', $aircraft->id)->first(['held_by_type', 'held_by_id', 'held_for_user_id', 'held_until']);
    $writer = app(HoldWriter::class);
    $same = [...$raw, 'held_for_user_id' => 5, 'held_until' => Carbon::parse('2026-12-02 13:00:00', 'UTC')];
    $statements = [];
    DB::listen(function (QueryExecuted $query) use (&$statements): void {
        $statements[] = strtolower(strtok($query->sql, ' '));
    });

    expect($writer->compareAndSet($aircraft, $raw, $same))->toBeTrue()
        ->and($statements)->toBe(['select']);

    writeHold($aircraft, ['held_by_type' => Bid::class, 'held_by_id' => '2']);

    expect($writer->compareAndSet($aircraft, $raw, $same))->toBeFalse()
        ->and($aircraft->fresh()->held_by_id)->toBe('2');
});

it('re-holds with identical values for the same holder', function (): void {
    $aircraft = Aircraft::factory()->create();
    $bid = Bid::factory()->create();
    $pilot = User::factory()->create();
    $until = Carbon::now('UTC')->addDay();
    $hold = app(HoldAircraft::class);

    expect($hold->handle($aircraft, $bid, $pilot, $until))->toBeTrue()
        ->and($hold->handle($aircraft, $bid, $pilot, $until))->toBeTrue()
        ->and($aircraft->fresh()->isHeldBy($bid))->toBeTrue();
});

it('renews only for the current holder', function (): void {
    $aircraft = Aircraft::factory()->create();
    [$bid, $other] = Bid::factory()->count(2)->create();
    $renew = app(RenewAircraftHold::class);
    app(HoldAircraft::class)->handle($aircraft, $bid, null, Carbon::now('UTC')->addHour());
    $later = Carbon::now('UTC')->addDays(3);

    expect($renew->handle($aircraft, $other, $later))->toBeFalse()
        ->and($aircraft->fresh()->held_until->equalTo(Carbon::now('UTC')->addHour()))->toBeTrue()
        ->and($renew->handle($aircraft, $bid, $later))->toBeTrue()
        ->and($aircraft->fresh()->held_until->equalTo($later))->toBeTrue()
        ->and($aircraft->fresh()->held_by_id)->toBe((string) $bid->id);

    Carbon::setTestNow(Carbon::now('UTC')->addDays(4));

    expect($renew->handle($aircraft, $bid, Carbon::now('UTC')->addDay()))->toBeFalse();
});

it('transfers from one holder to another atomically', function (): void {
    Event::fake([AircraftHeld::class, AircraftReleased::class]);
    $aircraft = Aircraft::factory()->create();
    $pilot = User::factory()->create();
    [$bid, $pirep, $stranger] = Bid::factory()->count(3)->create();
    $transfer = app(TransferAircraftHold::class);
    app(HoldAircraft::class)->handle($aircraft, $bid, $pilot, Carbon::now('UTC')->addHour());

    expect($transfer->handle($aircraft, $stranger, $pirep))->toBeFalse()
        ->and($aircraft->fresh()->held_by_id)->toBe((string) $bid->id)
        ->and($transfer->handle($aircraft, $bid, $pirep))->toBeTrue();

    $fresh = $aircraft->fresh();
    expect($fresh->held_by_id)->toBe((string) $pirep->id)
        ->and($fresh->held_for_user_id)->toBe($pilot->id)
        ->and($fresh->held_until)->toBeNull();

    Event::assertDispatched(AircraftHeld::class, fn (AircraftHeld $event): bool => $event->holderId === (string) $pirep->id
        && $event->forUserId === $pilot->id);
    Event::assertDispatched(AircraftReleased::class, fn (AircraftReleased $event): bool => $event->holderId === (string) $bid->id
        && $event->reason === AircraftReleaseReason::Transferred);
});

it('releases only for the current holder and fires AircraftReleased(released)', function (): void {
    Event::fake([AircraftReleased::class]);
    $aircraft = Aircraft::factory()->create();
    $pilot = User::factory()->create();
    [$bid, $other] = Bid::factory()->count(2)->create();
    $release = app(ReleaseAircraft::class);
    app(HoldAircraft::class)->handle($aircraft, $bid, $pilot);

    expect($release->handle($aircraft, $other))->toBeFalse()
        ->and($aircraft->fresh()->held_by_id)->toBe((string) $bid->id);
    Event::assertNotDispatched(AircraftReleased::class);

    expect($release->handle($aircraft, $bid))->toBeTrue();

    $fresh = $aircraft->fresh();
    expect($fresh->held_by_type)->toBeNull()
        ->and($fresh->held_by_id)->toBeNull()
        ->and($fresh->held_for_user_id)->toBeNull()
        ->and($fresh->held_until)->toBeNull()
        ->and($release->handle($aircraft, $bid))->toBeFalse();

    Event::assertDispatchedTimes(AircraftReleased::class, 1);
    Event::assertDispatched(AircraftReleased::class, fn (AircraftReleased $event): bool => $event->holderId === (string) $bid->id
        && $event->forUserId === $pilot->id
        && $event->reason === AircraftReleaseReason::Released);
});

it('lets only the super admin force release', function (): void {
    Event::fake([AircraftReleased::class]);
    $aircraft = Aircraft::factory()->create();
    $bid = Bid::factory()->create();
    $pilot = User::factory()->create();
    app(HoldAircraft::class)->handle($aircraft, $bid, $pilot);

    Permission::firstOrCreate(['name' => 'edit:aircraft', 'guard_name' => 'web']);
    $admin = User::factory()->create();
    $admin->givePermissionTo('edit:aircraft');

    expect(fn () => app(ForceReleaseAircraft::class)->handle($aircraft, $admin->fresh()))
        ->toThrow(AuthorizationException::class);
    expect($aircraft->fresh()->held_by_id)->toBe((string) $bid->id);

    Role::firstOrCreate(['name' => Role::superAdminName(), 'guard_name' => 'web']);
    app(ForceReleaseAircraft::class)->handle($aircraft, createAdminUser());

    $fresh = $aircraft->fresh();
    expect($fresh->held_by_type)->toBeNull()
        ->and($fresh->held_by_id)->toBeNull()
        ->and($fresh->held_for_user_id)->toBeNull()
        ->and($fresh->held_until)->toBeNull();

    Event::assertDispatched(AircraftReleased::class, fn (AircraftReleased $event): bool => $event->holderId === (string) $bid->id
        && $event->forUserId === $pilot->id
        && $event->reason === AircraftReleaseReason::Overridden);
});

it('names a holder whose class is missing in the exception message', function (): void {
    $aircraft = Aircraft::factory()->create();
    writeHold($aircraft, ['held_by_type' => 'Modules\\Gone\\Trip', 'held_by_id' => 'abc']);

    expect(fn () => app(HoldAircraft::class)->handle($aircraft, Bid::factory()->create(), User::factory()->create()))
        ->toThrow(AircraftAlreadyHeld::class, 'This aircraft is held by Trip #abc');
});

it('reports a held aircraft as a 409 problem', function (): void {
    $aircraft = Aircraft::factory()->create();
    $exception = new AircraftAlreadyHeld($aircraft, 'Taken');

    expect($exception->getStatusCode())->toBe(409)
        ->and($exception->getErrorType())->toBe('aircraft-held')
        ->and($exception->getErrorDetails())->toBe('Taken')
        ->and($exception->getErrorMetadata())->toBe(['aircraft_id' => $aircraft->id]);
});

it('keeps BidExistsForAircraft catchable as AircraftAlreadyHeld', function (): void {
    $aircraft = Aircraft::factory()->create();
    $exception = new BidExistsForAircraft($aircraft);

    expect($exception)->toBeInstanceOf(AircraftAlreadyHeld::class)
        ->and($exception->getStatusCode())->toBe(409)
        ->and($exception->getMessage())->toBe('A bid already exists for this aircraft')
        ->and($exception->getErrorType())->toBe('bid-exists')
        ->and($exception->getErrorMetadata())->toBe(['aircraft_id' => $aircraft->id]);
});
