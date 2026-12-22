<?php

declare(strict_types=1);

use App\Enums\PirepState;
use App\Features\AircraftHolds\Exceptions\AircraftAlreadyHeld;
use App\Features\Bids\Actions\PlaceBid;
use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\Bid;
use App\Models\Flight;
use App\Models\Pirep;
use App\Models\SimBrief;
use App\Models\SimBriefAttempt;
use App\Models\Subfleet;
use App\Models\User;
use App\Services\BidService;
use App\Services\SimBriefService;
use App\Support\Utils;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    tourSettingsBaseline();
    updateSetting('operations.block_aircraft', true);
    updateSetting('simbrief.expire_hours', 6);
    Carbon::setTestNow('2026-12-02 12:00:00');
    Storage::fake();
    Http::fake([
        'simbrief.com/*' => Http::response(readDataFile('simbrief/briefing.json'), 200, ['Content-Type' => 'application/json']),
    ]);
});

afterEach(function (): void {
    Carbon::setTestNow();
});

/**
 * @return array{user: User, flight: Flight, aircraft: Aircraft}
 */
function ofpHoldFixture(): array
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

function downloadOfpHolding(User $user, Flight $flight, Aircraft $aircraft, ?string $ofpId = null): ?SimBrief
{
    return app(SimBriefService::class)->downloadOfp(
        $user,
        'static_id',
        $ofpId ?? Utils::generateNewId(),
        $flight->id,
        (string) $aircraft->id,
    );
}

/**
 * Record a hold straight on the row, as another holder would have.
 */
function holdOfpAircraftFor(Aircraft $aircraft, User $pilot, string $holderType = 'App\Modules\Foo'): void
{
    DB::table('aircraft')->where('id', $aircraft->id)->update([
        'held_by_type'     => $holderType,
        'held_by_id'       => '7',
        'held_for_user_id' => $pilot->id,
        'held_until'       => null,
    ]);
}

it('holds the aircraft when an OFP is downloaded', function (): void {
    ['user' => $user, 'flight' => $flight, 'aircraft' => $aircraft] = ofpHoldFixture();

    $ofp = downloadOfpHolding($user, $flight, $aircraft);

    expect($ofp)->toBeInstanceOf(SimBrief::class);

    $aircraft->refresh();
    expect($aircraft->held_by_type)->toBe(SimBrief::class)
        ->and($aircraft->held_by_id)->toBe((string) $ofp->id)
        ->and($aircraft->held_for_user_id)->toBe($user->id)
        ->and($aircraft->held_until->equalTo($ofp->created_at->copy()->addHours(6)))->toBeTrue()
        ->and(app(SimBriefService::class)->ofpHoldUntil($ofp)?->equalTo($aircraft->held_until))->toBeTrue()
        ->and($aircraft->holdLabel())->toBe('Flight plan: '.$flight->ident.' ('.$user->ident.')')
        ->and($ofp->aircraftHoldUrl())->toBeNull();
});

it('refuses an OFP on an aircraft held for another pilot', function (): void {
    ['user' => $user, 'flight' => $flight, 'aircraft' => $aircraft] = ofpHoldFixture();
    holdOfpAircraftFor($aircraft, User::factory()->create());

    expect(fn (): ?SimBrief => downloadOfpHolding($user, $flight, $aircraft))
        ->toThrow(AircraftAlreadyHeld::class, 'This aircraft is held by Foo #7');

    expect(SimBrief::query()->count())->toBe(0)
        ->and($aircraft->refresh()->held_by_type)->toBe('App\Modules\Foo');
});

it('refuses an OFP on an aircraft another pilot bid on', function (): void {
    ['user' => $user, 'flight' => $flight, 'aircraft' => $aircraft] = ofpHoldFixture();
    $other = User::factory()->create(['airline_id' => $user->airline_id, 'curr_airport_id' => $user->curr_airport_id]);
    $bid = app(PlaceBid::class)->handle($flight, $other, $aircraft);

    expect(fn (): ?SimBrief => downloadOfpHolding($user, $flight, $aircraft))
        ->toThrow(AircraftAlreadyHeld::class, $aircraft->refresh()->holdLabel());

    expect(SimBrief::query()->count())->toBe(0)
        ->and($aircraft->refresh()->isHeldBy($bid))->toBeTrue();
});

it('answers the Airside poll with the holder when the aircraft was taken meanwhile', function (): void {
    ['user' => $user, 'flight' => $flight, 'aircraft' => $aircraft] = ofpHoldFixture();
    holdOfpAircraftFor($aircraft, User::factory()->create());
    $attempt = SimBriefAttempt::query()->create([
        'static_id'   => 'attempt-static-id',
        'user_id'     => $user->id,
        'flight_id'   => $flight->id,
        'aircraft_id' => $aircraft->id,
        'expires_at'  => Carbon::now('UTC')->addHours(2),
    ]);

    test()->actingAs($user)
        ->postJson(route('frontend.ofp.attempt.poll', $attempt->static_id))
        ->assertStatus(409)
        ->assertJsonPath('type', 'aircraft-held')
        ->assertJsonPath('message', 'This aircraft is held by Foo #7');

    expect(SimBrief::query()->count())->toBe(0)
        ->and(SimBriefAttempt::query()->whereKey($attempt->static_id)->exists())->toBeTrue();
});

it('tells the Seven SimBrief poll who holds the aircraft', function (): void {
    ['user' => $user, 'flight' => $flight, 'aircraft' => $aircraft] = ofpHoldFixture();
    holdOfpAircraftFor($aircraft, User::factory()->create());

    test()->actingAs($user)
        ->getJson('/simbrief/check_ofp?'.http_build_query([
            'static_id'   => 'static_id',
            'ofp_id'      => Utils::generateNewId(),
            'flight_id'   => $flight->id,
            'aircraft_id' => (string) $aircraft->id,
        ]))
        ->assertStatus(409)
        ->assertJsonPath('details', 'This aircraft is held by Foo #7');
});

it('flashes the holder when a Seven OFP update is refused', function (): void {
    ['user' => $user, 'flight' => $flight, 'aircraft' => $aircraft] = ofpHoldFixture();
    holdOfpAircraftFor($aircraft, User::factory()->create());

    test()->actingAs($user)
        ->from('/flights')
        ->get('/simbrief/update_ofp?'.http_build_query([
            'sb_static_id' => 'static_id',
            'ofp_id'       => Utils::generateNewId(),
            'flight_id'    => $flight->id,
            'aircraft_id'  => (string) $aircraft->id,
        ]))
        ->assertRedirect('/flights');

    expect(collect(session('flash_notification'))->pluck('message')->all())
        ->toContain('This aircraft is held by Foo #7');
});

it('takes no hold when the aircraft is already held for the pilot', function (): void {
    ['user' => $user, 'flight' => $flight, 'aircraft' => $aircraft] = ofpHoldFixture();
    $bid = app(PlaceBid::class)->handle($flight, $user, $aircraft);

    $ofp = downloadOfpHolding($user, $flight, $aircraft);

    expect($ofp)->toBeInstanceOf(SimBrief::class)
        ->and($aircraft->refresh()->isHeldBy($bid))->toBeTrue();
});

it('releases the OFP hold when the OFP is deleted or expires', function (): void {
    ['user' => $user, 'flight' => $flight, 'aircraft' => $aircraft] = ofpHoldFixture();

    $deleted = downloadOfpHolding($user, $flight, $aircraft);
    expect($aircraft->refresh()->isHeldBy($deleted))->toBeTrue();
    $deleted->delete();
    expect($aircraft->refresh()->held_by_type)->toBeNull();

    $expiring = downloadOfpHolding($user, $flight, $aircraft);
    expect($aircraft->refresh()->isHeldBy($expiring))->toBeTrue();
    Carbon::setTestNow(Carbon::now()->addHours(7));
    app(SimBriefService::class)->removeExpiredEntries();

    expect(SimBrief::query()->count())->toBe(0)
        ->and($aircraft->refresh()->held_by_type)->toBeNull();
});

it('releases the OFP hold when its bid is removed and OFPs are bid-only', function (): void {
    updateSetting('simbrief.only_bids', true);
    ['user' => $user, 'flight' => $flight, 'aircraft' => $aircraft] = ofpHoldFixture();
    Bid::factory()->create(['user_id' => $user->id, 'flight_id' => $flight->id, 'aircraft_id' => null]);
    $ofp = downloadOfpHolding($user, $flight, $aircraft);
    expect($aircraft->refresh()->isHeldBy($ofp))->toBeTrue();

    app(BidService::class)->removeBid($flight, $user);

    expect(SimBrief::query()->count())->toBe(0)
        ->and($aircraft->refresh()->held_by_type)->toBeNull();
});

it('moves the hold when a re-downloaded OFP changes aircraft', function (): void {
    ['user' => $user, 'flight' => $flight, 'aircraft' => $first] = ofpHoldFixture();
    $second = Aircraft::factory()->create(['subfleet_id' => $first->subfleet_id, 'airport_id' => $first->airport_id]);

    $ofp = downloadOfpHolding($user, $flight, $first);
    $again = downloadOfpHolding($user, $flight, $second, (string) $ofp->id);

    expect($again?->id)->toBe($ofp->id)
        ->and($first->refresh()->held_by_type)->toBeNull()
        ->and($second->refresh()->isHeldBy($ofp))->toBeTrue();
});

it('takes no hold when blocking is off', function (): void {
    updateSetting('operations.block_aircraft', false);
    ['user' => $user, 'flight' => $flight, 'aircraft' => $aircraft] = ofpHoldFixture();
    holdOfpAircraftFor($aircraft, User::factory()->create());

    expect(downloadOfpHolding($user, $flight, $aircraft))->toBeInstanceOf(SimBrief::class)
        ->and($aircraft->refresh()->held_by_type)->toBe('App\Modules\Foo');
});

it('releases the OFP hold when the OFP is attached to a manual PIREP', function (): void {
    ['user' => $user, 'flight' => $flight, 'aircraft' => $aircraft] = ofpHoldFixture();
    $ofp = downloadOfpHolding($user, $flight, $aircraft);
    $pirep = Pirep::factory()->create(['user_id' => $user->id, 'aircraft_id' => $aircraft->id, 'state' => PirepState::PENDING]);

    app(SimBriefService::class)->attachSimbriefToPirep($pirep, $ofp);

    expect($aircraft->refresh()->held_by_type)->toBeNull();
});
