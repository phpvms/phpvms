<?php

declare(strict_types=1);

use App\Exceptions\BidExistsForAircraft;
use App\Features\Bids\Actions\PlaceBid;
use App\Features\Bids\Queries\PilotBids;
use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\Bid;
use App\Models\Flight;
use App\Models\Subfleet;
use App\Models\User;
use App\Services\BidService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function (): void {
    tourSettingsBaseline();
    updateSetting('operations.block_aircraft', true);
    updateSetting('bids.expire_time', 24);
    Carbon::setTestNow('2026-12-02 12:00:00');
});

afterEach(function (): void {
    Carbon::setTestNow();
});

/**
 * @return array{user: User, flight: Flight, aircraft: Aircraft}
 */
function bidHoldFixture(): array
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

it('holds the aircraft for the pilot when a bid is placed with it', function (): void {
    ['user' => $user, 'flight' => $flight, 'aircraft' => $aircraft] = bidHoldFixture();

    $bid = app(PlaceBid::class)->handle($flight, $user, $aircraft);

    $aircraft->refresh();
    expect($aircraft->held_by_type)->toBe(Bid::class)
        ->and($aircraft->held_by_id)->toBe((string) $bid->id)
        ->and($aircraft->held_for_user_id)->toBe($user->id)
        ->and($aircraft->held_until->equalTo($bid->created_at->copy()->addHours(24)))->toBeTrue()
        ->and($aircraft->holdLabel())->toBe($bid->aircraftHoldLabel())
        ->and($bid->aircraftHoldLabel())->toBe('Bid: '.$flight->ident.' ('.$user->ident.')')
        ->and($bid->aircraftHoldUrl())->toBeNull();
});

it('holds with no expiry when bids.expire_time is 0', function (): void {
    updateSetting('bids.expire_time', 0);
    ['user' => $user, 'flight' => $flight, 'aircraft' => $aircraft] = bidHoldFixture();

    app(PlaceBid::class)->handle($flight, $user, $aircraft);

    $aircraft->refresh();
    expect($aircraft->held_by_type)->toBe(Bid::class)
        ->and($aircraft->held_until)->toBeNull();
});

it('takes no hold when the aircraft is already held for the same pilot', function (): void {
    ['user' => $user, 'flight' => $flight, 'aircraft' => $aircraft] = bidHoldFixture();
    DB::table('aircraft')->where('id', $aircraft->id)->update([
        'held_by_type'     => 'App\Modules\Foo',
        'held_by_id'       => '7',
        'held_for_user_id' => $user->id,
        'held_until'       => null,
    ]);

    app(PlaceBid::class)->handle($flight, $user, $aircraft);

    $aircraft->refresh();
    expect($aircraft->held_by_type)->toBe('App\Modules\Foo')
        ->and($aircraft->held_by_id)->toBe('7');
});

it('refuses a bid on an aircraft held for another pilot with BidExistsForAircraft', function (): void {
    ['user' => $user, 'flight' => $flight, 'aircraft' => $aircraft] = bidHoldFixture();
    $other = User::factory()->create(['curr_airport_id' => $user->curr_airport_id, 'airline_id' => $user->airline_id]);
    DB::table('aircraft')->where('id', $aircraft->id)->update([
        'held_by_type'     => 'App\Modules\Foo',
        'held_by_id'       => '7',
        'held_for_user_id' => $other->id,
        'held_until'       => null,
    ]);

    expect(fn () => app(PlaceBid::class)->handle($flight, $user, $aircraft))
        ->toThrow(BidExistsForAircraft::class);
    expect(Bid::query()->count())->toBe(0);
});

it('releases the hold when the bid is removed', function (): void {
    ['user' => $user, 'flight' => $flight, 'aircraft' => $aircraft] = bidHoldFixture();
    app(PlaceBid::class)->handle($flight, $user, $aircraft);
    expect($aircraft->refresh()->isHeld())->toBeTrue();

    app(BidService::class)->removeBid($flight, $user);

    $aircraft->refresh();
    expect($aircraft->held_by_type)->toBeNull()
        ->and($aircraft->isHeld())->toBeFalse();
});

it('clears aircraft_released_at when the pilot picks an aircraft again', function (): void {
    ['user' => $user, 'flight' => $flight, 'aircraft' => $aircraft] = bidHoldFixture();
    $bid = Bid::factory()->create([
        'user_id'              => $user->id,
        'flight_id'            => $flight->id,
        'aircraft_id'          => null,
        'aircraft_released_at' => Carbon::now()->subHour(),
    ]);

    app(PlaceBid::class)->handle($flight, $user, $aircraft);

    $bid->refresh();
    expect($bid->aircraft_id)->toBe($aircraft->id)
        ->and($bid->aircraft_released_at)->toBeNull()
        ->and($aircraft->refresh()->isHeldBy($bid))->toBeTrue();
});

it('takes no hold and keeps today behaviour when blocking is off', function (): void {
    updateSetting('operations.block_aircraft', false);
    ['user' => $user, 'flight' => $flight, 'aircraft' => $aircraft] = bidHoldFixture();

    $bid = app(PlaceBid::class)->handle($flight, $user, $aircraft);

    expect($bid->aircraft_id)->toBe($aircraft->id)
        ->and($aircraft->refresh()->held_by_type)->toBeNull();
});

it('releases the hold of a bid whose flight is gone when the pilot lists bids', function (): void {
    ['user' => $user, 'flight' => $flight, 'aircraft' => $aircraft] = bidHoldFixture();
    $bid = app(PlaceBid::class)->handle($flight, $user, $aircraft);
    expect($aircraft->refresh()->isHeldBy($bid))->toBeTrue();

    Schema::disableForeignKeyConstraints();
    DB::table('flights')->where('id', $flight->id)->delete();
    Schema::enableForeignKeyConstraints();

    app(PilotBids::class)->for($user);

    expect(Bid::query()->count())->toBe(0)
        ->and($aircraft->refresh()->held_by_type)->toBeNull();
});
