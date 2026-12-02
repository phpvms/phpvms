<?php

declare(strict_types=1);

use App\Enums\PirepState;
use App\Features\Bids\Actions\PlaceBid;
use App\Features\Tour\Models\UserTour;
use App\Filament\Resources\Pireps\Pages\EditPirep;
use App\Filament\Resources\Pireps\PirepResource;
use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\Flight;
use App\Models\Pirep;
use App\Models\SimBrief;
use App\Models\Subfleet;
use App\Models\User;
use App\Services\SimBriefService;
use App\Support\Utils;
use Database\Seeders\RolesPermissionsSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;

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
 * @return array{user: User, flight: Flight, aircraft: Aircraft, subfleet: Subfleet}
 */
function pirepHoldFixture(): array
{
    $departure = Airport::factory()->create();
    $arrival = Airport::factory()->create();
    $user = User::factory()->create(['curr_airport_id' => $departure->id]);
    $subfleet = Subfleet::factory()->create(['airline_id' => $user->airline_id]);
    $aircraft = Aircraft::factory()->create(['subfleet_id' => $subfleet->id, 'airport_id' => $departure->id]);
    $flight = Flight::factory()->hasAttached($subfleet)->create([
        'airline_id'     => $user->airline_id,
        'dpt_airport_id' => $departure->id,
        'arr_airport_id' => $arrival->id,
    ]);

    return ['user' => $user, 'flight' => $flight, 'aircraft' => $aircraft, 'subfleet' => $subfleet];
}

/**
 * Prefile through the ACARS API, as the pilot.
 *
 * @param array<string, mixed> $extra
 */
function prefileHeldFlight(User $user, Flight $flight, Aircraft $aircraft, array $extra = []): TestResponse
{
    apiAs($user);

    return test()->post('/api/pireps/prefile', array_merge([
        'airline_id'     => $flight->airline_id,
        'aircraft_id'    => $aircraft->id,
        'flight_id'      => $flight->id,
        'flight_number'  => $flight->flight_number,
        'dpt_airport_id' => $flight->dpt_airport_id,
        'arr_airport_id' => $flight->arr_airport_id,
        'level'          => 38000,
        'source_name'    => 'PirepHoldsTest',
    ], $extra));
}

/**
 * File through the ACARS API, as the pilot last authenticated.
 *
 * @param array<string, mixed> $extra
 */
function fileHeldFlight(string $pirepId, array $extra = []): TestResponse
{
    return test()->post('/api/pireps/'.$pirepId.'/file', array_merge([
        'flight_time' => 60,
        'distance'    => 400,
    ], $extra));
}

/**
 * Record a hold straight on the row, as another holder would have.
 */
function holdPirepAircraftFor(Aircraft $aircraft, User $pilot, string $holderType = 'App\Modules\Foo', string $holderId = '7'): void
{
    DB::table('aircraft')->where('id', $aircraft->id)->update([
        'held_by_type'     => $holderType,
        'held_by_id'       => $holderId,
        'held_for_user_id' => $pilot->id,
        'held_until'       => null,
    ]);
}

it('holds a free aircraft for the PIREP with no expiry, also when the prefile is a duplicate', function (): void {
    ['user' => $user, 'flight' => $flight, 'aircraft' => $aircraft] = pirepHoldFixture();

    $pirepId = prefileHeldFlight($user, $flight, $aircraft)->assertOk()->json('data.id');
    $pirep = Pirep::query()->findOrFail($pirepId);

    $aircraft->refresh();
    expect($aircraft->isHeldBy($pirep))->toBeTrue()
        ->and($aircraft->held_for_user_id)->toBe($user->id)
        ->and($aircraft->held_until)->toBeNull()
        ->and($aircraft->holdLabel())->toBe('PIREP: '.$pirep->ident.' ('.$user->ident.')')
        ->and($pirep->aircraftHoldUrl())->toBe(PirepResource::getUrl('view', ['record' => $pirep]));

    expect(prefileHeldFlight($user, $flight, $aircraft)->assertOk()->json('data.id'))->toBe($pirepId)
        ->and($aircraft->refresh()->isHeldBy($pirep))->toBeTrue();
});

it('transfers the bid hold to the PIREP on prefile', function (): void {
    ['user' => $user, 'flight' => $flight, 'aircraft' => $aircraft] = pirepHoldFixture();
    $bid = app(PlaceBid::class)->handle($flight, $user, $aircraft);
    expect($aircraft->refresh()->isHeldBy($bid))->toBeTrue();

    $pirepId = prefileHeldFlight($user, $flight, $aircraft)->assertOk()->json('data.id');

    $aircraft->refresh();
    expect($aircraft->held_by_type)->toBe(Pirep::class)
        ->and($aircraft->held_by_id)->toBe($pirepId)
        ->and($aircraft->held_for_user_id)->toBe($user->id)
        ->and($aircraft->held_until)->toBeNull();
});

it('transfers the OFP hold to the PIREP on prefile', function (bool $sendsSimbriefId): void {
    Storage::fake();
    Http::fake([
        'simbrief.com/*' => Http::response(readDataFile('simbrief/briefing.json'), 200, ['Content-Type' => 'application/json']),
    ]);
    ['user' => $user, 'flight' => $flight, 'aircraft' => $aircraft] = pirepHoldFixture();
    $ofp = app(SimBriefService::class)->downloadOfp($user, 'static_id', Utils::generateNewId(), $flight->id, (string) $aircraft->id);
    expect($ofp)->toBeInstanceOf(SimBrief::class)
        ->and($aircraft->refresh()->isHeldBy($ofp))->toBeTrue();

    $extra = $sendsSimbriefId ? ['simbrief_id' => $ofp->id] : ['flight_id' => null];
    $pirepId = prefileHeldFlight($user, $flight, $aircraft, $extra)->assertOk()->json('data.id');

    $aircraft->refresh();
    expect($aircraft->held_by_type)->toBe(Pirep::class)
        ->and($aircraft->held_by_id)->toBe($pirepId)
        ->and($aircraft->held_for_user_id)->toBe($user->id)
        ->and($aircraft->held_until)->toBeNull();
})->with([
    'named by simbrief_id'                  => [true],
    'without simbrief_id, without a flight' => [false],
]);

it("transfers the hold of the pilot's bid on another flight", function (): void {
    ['user' => $user, 'flight' => $flight, 'aircraft' => $aircraft, 'subfleet' => $subfleet] = pirepHoldFixture();
    $otherFlight = Flight::factory()->hasAttached($subfleet)->create([
        'airline_id'     => $user->airline_id,
        'dpt_airport_id' => $flight->dpt_airport_id,
    ]);
    $bid = app(PlaceBid::class)->handle($otherFlight, $user, $aircraft);
    expect($aircraft->refresh()->isHeldBy($bid))->toBeTrue();

    $pirepId = prefileHeldFlight($user, $flight, $aircraft)->assertOk()->json('data.id');

    $aircraft->refresh();
    expect($aircraft->held_by_type)->toBe(Pirep::class)
        ->and($aircraft->held_by_id)->toBe($pirepId)
        ->and($aircraft->held_until)->toBeNull();
});

it('keeps the tour hold and takes none on prefile of a tour leg', function (): void {
    ['user' => $user, 'flight' => $flight, 'aircraft' => $aircraft] = pirepHoldFixture();
    holdPirepAircraftFor($aircraft, $user, UserTour::class, 'tour-run');

    prefileHeldFlight($user, $flight, $aircraft)->assertOk();

    $aircraft->refresh();
    expect($aircraft->held_by_type)->toBe(UserTour::class)
        ->and($aircraft->held_by_id)->toBe('tour-run');
});

it('refuses prefile on an aircraft held for another pilot', function (): void {
    ['user' => $user, 'flight' => $flight, 'aircraft' => $aircraft] = pirepHoldFixture();
    holdPirepAircraftFor($aircraft, User::factory()->create());

    prefileHeldFlight($user, $flight, $aircraft)
        ->assertStatus(400)
        ->assertJsonPath('type', fn (string $type): bool => str_ends_with($type, 'aircraft-not-available'));

    expect(Pirep::query()->count())->toBe(0)
        ->and($aircraft->refresh()->held_by_type)->toBe('App\Modules\Foo');
});

it("refuses prefile when only another pilot's bid holds the aircraft", function (): void {
    ['user' => $user, 'flight' => $flight, 'aircraft' => $aircraft] = pirepHoldFixture();
    $other = User::factory()->create(['airline_id' => $user->airline_id, 'curr_airport_id' => $user->curr_airport_id]);
    $bid = app(PlaceBid::class)->handle($flight, $other, $aircraft);

    prefileHeldFlight($user, $flight, $aircraft)
        ->assertStatus(400)
        ->assertJsonPath('type', fn (string $type): bool => str_ends_with($type, 'aircraft-not-available'));

    expect(Pirep::query()->count())->toBe(0)
        ->and($aircraft->refresh()->isHeldBy($bid))->toBeTrue();
});

it('releases the PIREP hold on file, cancel and delete', function (): void {
    ['user' => $user, 'flight' => $flight, 'aircraft' => $filed, 'subfleet' => $subfleet] = pirepHoldFixture();
    $cancelled = Aircraft::factory()->create(['subfleet_id' => $subfleet->id, 'airport_id' => $filed->airport_id]);
    $deleted = Aircraft::factory()->create(['subfleet_id' => $subfleet->id, 'airport_id' => $filed->airport_id]);

    $filedId = prefileHeldFlight($user, $flight, $filed)->assertOk()->json('data.id');
    expect($filed->refresh()->held_by_id)->toBe($filedId);
    fileHeldFlight($filedId)->assertOk();
    expect(Pirep::query()->findOrFail($filedId)->state)->not->toBe(PirepState::IN_PROGRESS)
        ->and($filed->refresh()->held_by_type)->toBeNull();

    $cancelledId = prefileHeldFlight($user, $flight, $cancelled, ['flight_number' => '9001'])->assertOk()->json('data.id');
    expect($cancelled->refresh()->held_by_id)->toBe($cancelledId);
    test()->delete('/api/pireps/'.$cancelledId.'/cancel')->assertOk();
    expect($cancelled->refresh()->held_by_type)->toBeNull();

    $deletedId = prefileHeldFlight($user, $flight, $deleted, ['flight_number' => '9002'])->assertOk()->json('data.id');
    expect($deleted->refresh()->held_by_id)->toBe($deletedId);
    Pirep::query()->findOrFail($deletedId)->delete();
    expect($deleted->refresh()->held_by_type)->toBeNull();
});

it('moves the hold when the aircraft changes mid-flight, or refuses', function (): void {
    ['user' => $user, 'flight' => $flight, 'aircraft' => $first, 'subfleet' => $subfleet] = pirepHoldFixture();
    $taken = Aircraft::factory()->create(['subfleet_id' => $subfleet->id, 'airport_id' => $first->airport_id]);
    $second = Aircraft::factory()->create(['subfleet_id' => $subfleet->id, 'airport_id' => $first->airport_id]);
    $third = Aircraft::factory()->create(['subfleet_id' => $subfleet->id, 'airport_id' => $first->airport_id]);
    holdPirepAircraftFor($taken, User::factory()->create());

    $pirepId = prefileHeldFlight($user, $flight, $first)->assertOk()->json('data.id');
    $pirep = Pirep::query()->findOrFail($pirepId);
    $notAvailable = fn (string $type): bool => str_ends_with($type, 'aircraft-not-available');

    test()->post('/api/pireps/'.$pirepId.'/update', ['aircraft_id' => $taken->id])->assertStatus(400)->assertJsonPath('type', $notAvailable);
    fileHeldFlight($pirepId, ['aircraft_id' => $taken->id])->assertStatus(400)->assertJsonPath('type', $notAvailable);
    expect($pirep->refresh()->aircraft_id)->toBe($first->id)
        ->and($pirep->state)->toBe(PirepState::IN_PROGRESS)
        ->and($first->refresh()->isHeldBy($pirep))->toBeTrue()
        ->and($taken->refresh()->held_by_type)->toBe('App\Modules\Foo');

    test()->post('/api/pireps/'.$pirepId.'/update', ['aircraft_id' => $second->id])->assertOk();
    expect($pirep->refresh()->aircraft_id)->toBe($second->id)
        ->and($first->refresh()->held_by_type)->toBeNull()
        ->and($second->refresh()->isHeldBy($pirep))->toBeTrue()
        ->and($second->held_for_user_id)->toBe($user->id)
        ->and($second->held_until)->toBeNull();

    fileHeldFlight($pirepId, ['aircraft_id' => $third->id])->assertOk();
    expect($pirep->refresh()->aircraft_id)->toBe($third->id)
        ->and($second->refresh()->held_by_type)->toBeNull()
        ->and($third->refresh()->held_by_type)->toBeNull();
});

it('releases by holder when filing, cancelling or deleting, whatever aircraft_id now says', function (string $ending): void {
    ['user' => $user, 'flight' => $flight, 'aircraft' => $held, 'subfleet' => $subfleet] = pirepHoldFixture();
    $other = Aircraft::factory()->create(['subfleet_id' => $subfleet->id, 'airport_id' => $held->airport_id]);
    $pirepId = prefileHeldFlight($user, $flight, $held)->assertOk()->json('data.id');
    $pirep = Pirep::query()->findOrFail($pirepId);
    DB::table('pireps')->where('id', $pirepId)->update(['aircraft_id' => $other->id]);

    match ($ending) {
        'file'   => fileHeldFlight($pirepId)->assertOk(),
        'cancel' => test()->delete('/api/pireps/'.$pirepId.'/cancel')->assertOk(),
        'delete' => Pirep::query()->findOrFail($pirepId)->delete(),
        default  => throw new InvalidArgumentException('Unknown ending '.$ending),
    };

    expect($held->refresh()->held_by_type)->toBeNull()
        ->and($held->isHeldBy($pirep))->toBeFalse();
})->with(['file', 'cancel', 'delete']);

it("releases the old aircraft when a paused PIREP's aircraft changes", function (): void {
    ['user' => $user, 'flight' => $flight, 'aircraft' => $first, 'subfleet' => $subfleet] = pirepHoldFixture();
    $second = Aircraft::factory()->create(['subfleet_id' => $subfleet->id, 'airport_id' => $first->airport_id]);
    $pirepId = prefileHeldFlight($user, $flight, $first)->assertOk()->json('data.id');
    $pirep = Pirep::query()->findOrFail($pirepId);
    DB::table('pireps')->where('id', $pirepId)->update(['state' => PirepState::PAUSED->value]);

    test()->post('/api/pireps/'.$pirepId.'/update', ['aircraft_id' => $second->id])->assertOk();

    expect($pirep->refresh()->aircraft_id)->toBe($second->id)
        ->and($first->refresh()->held_by_type)->toBeNull()
        ->and($second->refresh()->held_by_type)->toBeNull();
});

it('releases the old aircraft when an admin moves a PIREP in progress to another aircraft', function (): void {
    test()->seed(RolesPermissionsSeeder::class);
    ['user' => $user, 'flight' => $flight, 'aircraft' => $first, 'subfleet' => $subfleet] = pirepHoldFixture();
    $second = Aircraft::factory()->create(['subfleet_id' => $subfleet->id, 'airport_id' => $first->airport_id]);
    $pirepId = prefileHeldFlight($user, $flight, $first)->assertOk()->json('data.id');
    $pirep = Pirep::query()->findOrFail($pirepId);
    expect($first->refresh()->isHeldBy($pirep))->toBeTrue();

    test()->actingAs(createAdminUser());
    Livewire::test(EditPirep::class, ['record' => $pirepId])
        ->fillForm(['aircraft_id' => $second->id, 'flight_number' => '1234'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($pirep->refresh()->aircraft_id)->toBe($second->id)
        ->and($first->refresh()->held_by_type)->toBeNull();
});

it('leaves no hold behind when a duplicate prefile names another aircraft', function (): void {
    ['user' => $user, 'flight' => $flight, 'aircraft' => $first, 'subfleet' => $subfleet] = pirepHoldFixture();
    $second = Aircraft::factory()->create(['subfleet_id' => $subfleet->id, 'airport_id' => $first->airport_id]);
    $pirepId = prefileHeldFlight($user, $flight, $first)->assertOk()->json('data.id');

    expect(prefileHeldFlight($user, $flight, $second)->assertOk()->json('data.id'))->toBe($pirepId);

    fileHeldFlight($pirepId)->assertOk();

    expect(Aircraft::query()->where('held_by_type', Pirep::class)->where('held_by_id', $pirepId)->exists())->toBeFalse()
        ->and($first->refresh()->held_by_type)->toBeNull()
        ->and($second->refresh()->held_by_type)->toBeNull();
});

it('takes no hold when the aircraft of a filed PIREP changes', function (): void {
    ['user' => $user, 'flight' => $flight, 'aircraft' => $first, 'subfleet' => $subfleet] = pirepHoldFixture();
    $second = Aircraft::factory()->create(['subfleet_id' => $subfleet->id, 'airport_id' => $first->airport_id]);
    $pirep = Pirep::factory()->create([
        'user_id'     => $user->id,
        'flight_id'   => $flight->id,
        'aircraft_id' => $first->id,
        'state'       => PirepState::PENDING,
    ]);
    apiAs($user);

    test()->post('/api/pireps/'.$pirep->id.'/update', ['aircraft_id' => $second->id])->assertOk();

    expect($pirep->refresh()->aircraft_id)->toBe($second->id)
        ->and($second->refresh()->held_by_type)->toBeNull()
        ->and($first->refresh()->held_by_type)->toBeNull();
});

it('takes no hold and ignores recorded holds when blocking is off', function (): void {
    updateSetting('operations.block_aircraft', false);
    ['user' => $user, 'flight' => $flight, 'aircraft' => $aircraft] = pirepHoldFixture();
    holdPirepAircraftFor($aircraft, User::factory()->create());

    prefileHeldFlight($user, $flight, $aircraft)->assertOk();

    expect($aircraft->refresh()->held_by_type)->toBe('App\Modules\Foo');
});
