<?php

declare(strict_types=1);

use App\Models\Aircraft;
use App\Models\Bid;
use App\Models\User;
use Illuminate\Support\Carbon;

beforeEach(function (): void {
    updateSetting('operations.block_aircraft', true);
});

afterEach(function (): void {
    Carbon::setTestNow();
});

/**
 * @param array<string, mixed> $hold
 */
function holdAircraft(array $hold): Aircraft
{
    $aircraft = Aircraft::factory()->create();
    $aircraft->forceFill($hold)->save();

    return $aircraft->refresh();
}

it('treats an aircraft with no holder as available to everyone', function (): void {
    $user = User::factory()->create();
    $aircraft = Aircraft::factory()->create();

    expect(Aircraft::availableTo($user)->whereKey($aircraft->id)->exists())->toBeTrue()
        ->and($aircraft->isHeld())->toBeFalse()
        ->and($aircraft->isAvailableTo($user))->toBeTrue()
        ->and($aircraft->holdLabel())->toBeNull();
});

it('hides an aircraft held for another pilot', function (): void {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $aircraft = holdAircraft([
        'held_by_type'     => Bid::class,
        'held_by_id'       => '1',
        'held_for_user_id' => $other->id,
        'held_until'       => null,
    ]);

    expect($aircraft->isHeld())->toBeTrue()
        ->and(Aircraft::held()->whereKey($aircraft->id)->exists())->toBeTrue()
        ->and(Aircraft::availableTo($user)->whereKey($aircraft->id)->exists())->toBeFalse()
        ->and(Aircraft::availableTo($other)->whereKey($aircraft->id)->exists())->toBeTrue()
        ->and($aircraft->isAvailableTo($user))->toBeFalse()
        ->and($aircraft->isAvailableTo($other))->toBeTrue()
        ->and($aircraft->heldFor->is($other))->toBeTrue();
});

it('recognises the holder', function (): void {
    $bid = Bid::factory()->create();
    $aircraft = holdAircraft([
        'held_by_type' => $bid->getMorphClass(),
        'held_by_id'   => (string) $bid->getKey(),
    ]);

    expect($aircraft->isHeldBy($bid))->toBeTrue()
        ->and($aircraft->isHeldBy(Bid::factory()->create()))->toBeFalse()
        ->and($aircraft->isHeldBy(User::factory()->create()))->toBeFalse();
});

it('ignores a hold whose held_until is now or in the past', function (): void {
    Carbon::setTestNow('2026-12-02 12:00:00');
    $user = User::factory()->create();
    $aircraft = holdAircraft([
        'held_by_type'     => Bid::class,
        'held_by_id'       => '1',
        'held_for_user_id' => User::factory()->create()->id,
        'held_until'       => '2026-12-02 12:00:00',
    ]);

    expect($aircraft->isHeld())->toBeFalse()
        ->and(Aircraft::held()->whereKey($aircraft->id)->exists())->toBeFalse()
        ->and(Aircraft::availableTo($user)->whereKey($aircraft->id)->exists())->toBeTrue();

    $aircraft->forceFill(['held_until' => '2026-12-02 12:00:01'])->save();

    expect($aircraft->isHeld())->toBeTrue()
        ->and(Aircraft::availableTo($user)->whereKey($aircraft->id)->exists())->toBeFalse();
});

it('adds no constraint when blocking is off', function (): void {
    updateSetting('operations.block_aircraft', false);
    $user = User::factory()->create();
    $aircraft = holdAircraft([
        'held_by_type'     => Bid::class,
        'held_by_id'       => '1',
        'held_for_user_id' => User::factory()->create()->id,
    ]);

    expect(Aircraft::availableTo($user)->whereKey($aircraft->id)->exists())->toBeTrue()
        ->and($aircraft->isAvailableTo($user))->toBeTrue();
});

it('labels a holder whose class no longer exists', function (): void {
    $aircraft = holdAircraft(['held_by_type' => 'Modules\\Gone\\Trip', 'held_by_id' => 'abc']);

    expect($aircraft->holdLabel())->toBe('Trip #abc');
});

it('labels a holder that does not implement HoldsAircraft by class and id', function (): void {
    $aircraft = holdAircraft(['held_by_type' => Bid::class, 'held_by_id' => '7']);

    expect($aircraft->holdLabel())->toBe('Bid #7');
});
