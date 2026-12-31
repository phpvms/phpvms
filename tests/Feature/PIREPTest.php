<?php

use App\Enums\AcarsType;
use App\Enums\PirepFieldSource;
use App\Enums\PirepSource;
use App\Enums\PirepState;
use App\Enums\UserState;
use App\Models\Acars;
use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\Bid;
use App\Models\Flight;
use App\Models\Navdata;
use App\Models\Pirep;
use App\Models\Rank;
use App\Models\User;
use App\Notifications\Messages\Broadcast\PirepDiverted;
use App\Notifications\Messages\Broadcast\PirepStatusChanged;
use App\Notifications\Messages\PirepAccepted;
use App\Notifications\Messages\PirepFiled;
use App\Notifications\Notifiables\PublicBroadcast;
use App\Services\AircraftService;
use App\Services\BidService;
use App\Services\PirepService;
use App\Support\Units\Fuel;
use Carbon\Carbon;
use Database\Seeders\RolesPermissionsSeeder;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;

use function Pest\Laravel\seed;

beforeEach(function (): void {
    loadYamlIntoDb('fleet');
});

function createNewRoute(): array
{
    $route = [];
    $navpoints = Navdata::factory()->count(5)->create();
    foreach ($navpoints as $point) {
        $route[] = $point->id;
    }

    return $route;
}

function getAcarsRoute(Pirep $pirep): array
{
    $saved_route = [];
    $route_points = Acars::where(
        ['pirep_id' => $pirep->id, 'type' => AcarsType::ROUTE]
    )->orderBy('order', 'asc')->get();

    foreach ($route_points as $point) {
        $saved_route[] = $point->name;
    }

    return $saved_route;
}

test('add pirep', function (): void {
    $user = User::factory()->create();
    apiAs($user);

    Notification::fake();

    $pirepSvc = app(PirepService::class);

    $route = createNewRoute();
    $pirep = Pirep::factory()->create([
        'user_id' => $user->id,
        'route'   => implode(' ', $route),
    ]);

    $pirep = $pirepSvc->create($pirep, []);

    $pirepSvc->saveRoute($pirep);

    /*
     * Check the initial state info
     */
    expect($pirep->state)->toEqual(PirepState::PENDING);

    /**
     * Now set the PIREP state to ACCEPTED
     */
    $new_pirep_count = $pirep->user->flights + 1;
    $new_flight_time = $pirep->user->flight_time + $pirep->flight_time;

    $pirepSvc->changeState($pirep, PirepState::ACCEPTED);
    expect($pirep->pilot->flights)->toEqual($new_pirep_count)
        ->and($pirep->pilot->flight_time)->toEqual($new_flight_time)
        ->and($pirep->pilot->curr_airport_id)->toEqual($pirep->arr_airport_id)
        ->and($pirep->arr_airport_id)->toEqual($pirep->aircraft->airport_id);

    // Check the location of the current aircraft

    // Also check via API:
    $this->get('/api/fleet/aircraft/'.$pirep->aircraft_id, [])
        ->assertJson(['data' => ['airport_id' => $pirep->arr_airport_id]]);

    // Make sure a notification was sent out to both the user and the admin(s)
    Notification::assertSentTo([$user], PirepAccepted::class);

    // Try cancelling it
    $uri = '/api/pireps/'.$pirep->id.'/cancel';
    $response = $this->put($uri);
    $response->assertStatus(400);

    // Try updating some data on it
    $uri = '/api/pireps/'.$pirep->id.'/update';
    $response = $this->put($uri, [
        'state' => 'FIL',
    ]);

    $response->assertStatus(400);

    /**
     * Now go from ACCEPTED to REJECTED
     */
    $new_pirep_count = $pirep->pilot->flights - 1;
    $new_flight_time = $pirep->pilot->flight_time - $pirep->flight_time;
    $pirepSvc->changeState($pirep, PirepState::REJECTED);
    expect($pirep->pilot->flights)->toEqual($new_pirep_count)
        ->and($pirep->pilot->flight_time)->toEqual($new_flight_time)
        ->and($pirep->pilot->curr_airport_id)->toEqual($pirep->arr_airport_id);

    /**
     * Check the ACARS table
     */
    $saved_route = getAcarsRoute($pirep);
    expect($saved_route)->toEqual($route);

    /**
     * Recreate the route with new options points. Make sure that the
     * old route is erased from the ACARS table and then recreated
     */
    $route = createNewRoute();
    $pirep->route = implode(' ', $route);
    $pirep->save();

    // this should delete the old route from the acars table
    $pirepSvc->saveRoute($pirep);

    $saved_route = getAcarsRoute($pirep);
    expect($saved_route)->toEqual($route);
});

test('unit fields', function (): void {
    $pirep = createPirep([], ['state' => PirepState::ACCEPTED]);
    $pirep->save();

    $uri = '/api/pireps/'.$pirep->id;

    $response = $this->get($uri);
    $body = $response->json('data');

    // The API rounds units to two decimals, so compare to that precision: rounding
    // both sides to whole numbers fails when the raw value sits just under .5.
    expect($body['block_fuel'])->toHaveKeys(['lbs', 'kg'])
        ->and($body['block_fuel']['lbs'])->toEqualWithDelta($pirep->block_fuel->toUnit('lbs'), 0.01)
        ->and($body['fuel_used'])->toHaveKeys(['lbs', 'kg'])
        ->and($body['fuel_used']['lbs'])->toEqualWithDelta($pirep->fuel_used->toUnit('lbs'), 0.01)
        ->and($body['distance'])->toHaveKeys(['km', 'nmi', 'mi'])
        ->and($body['distance']['nmi'])->toEqualWithDelta($pirep->distance->toUnit('nmi'), 0.01)
        ->and($body['planned_distance'])->toHaveKeys(['km', 'nmi', 'mi'])
        ->and($body['planned_distance']['nmi'])->toEqualWithDelta($pirep->planned_distance->toUnit('nmi'), 0.01);

    // Check conversion on save
    $val = random_int(1000, 9999999);
    $pirep->block_fuel = $val;
    $pirep->fuel_used = $val;

    // no conversion with plain numbers
    expect($val)->toEqual($pirep->block_fuel->internal(2))
        ->and($val)->toEqual($pirep->fuel_used->internal(2));

    // no conversion with lbs
    $pirep->block_fuel = new Fuel($val, 'lbs');
    expect(round($val, 2))->toEqual($pirep->block_fuel->internal(2));

    $pirep->fuel_used = new Fuel($val, 'lbs');
    expect(round($val, 2))->toEqual($pirep->fuel_used->internal(2));

    // conversion of kg to lbs
    $pirep->block_fuel = new Fuel($val, 'kg');
    expect(Fuel::make($val, 'kg')->toUnit('lbs', 2))->toEqual($pirep->block_fuel->internal(2));

    $pirep->fuel_used = new Fuel($val, 'kg');
    expect(Fuel::make($val, 'kg')->toUnit('lbs', 2))->toEqual($pirep->fuel_used->internal(2));
});

test('get user pireps', function (): void {
    $user = User::factory()->create();
    apiAs($user);

    $pirep_done = Pirep::factory()->create([
        'user_id' => $user->id,
        'state'   => PirepState::ACCEPTED,
    ]);

    $pirep_in_progress = Pirep::factory()->create([
        'user_id' => $user->id,
        'state'   => PirepState::IN_PROGRESS,
    ]);

    $pirep_cancelled = Pirep::factory()->create([
        'user_id' => $user->id,
        'state'   => PirepState::CANCELLED,
    ]);

    $pireps = $this->get('/api/user/pireps')
        ->assertStatus(200)
        ->json();

    $pirep_ids = collect($pireps['data'])->pluck('id');

    expect($pirep_ids->contains($pirep_done->id))->toBeTrue()
        ->and($pirep_ids->contains($pirep_in_progress->id))->toBeTrue()
        ->and($pirep_ids->contains($pirep_cancelled->id))->toBeFalse();

    // Get only status
    $pireps = $this->get('/api/user/pireps?state='.PirepState::IN_PROGRESS->value)
        ->assertStatus(200)
        ->json();

    $pirep_ids = collect($pireps['data'])->pluck('id');
    expect($pirep_ids->contains($pirep_in_progress->id))->toBeTrue()
        ->and($pirep_ids->contains($pirep_done->id))->toBeFalse()
        ->and($pirep_ids->contains($pirep_cancelled->id))->toBeFalse();
});

test('pirep notifications', function (): void {
    seed(RolesPermissionsSeeder::class);

    $pirepSvc = app(PirepService::class);

    Notification::fake();

    $rank = Rank::factory()->create();

    $user = User::factory()->create([
        'name'        => 'testPirepNotifications user',
        'flights'     => 0,
        'flight_time' => 0,
        'rank_id'     => $rank->id,
    ]);

    $admin = createAdminUser(['name' => 'testPirepNotifications Admin']);

    $pirep = Pirep::factory()->create([
        'airline_id' => 1,
        'user_id'    => $user->id,
    ]);

    $pirepSvc->create($pirep);
    $pirepSvc->submit($pirep);

    // Make sure a notification was sent out to the admin
    Notification::assertSentTo([$admin], PirepFiled::class);
    Notification::assertNotSentTo([$user], PirepFiled::class);
});

test('pilot stats incr', function (): void {
    $pirepSvc = app(PirepService::class);
    updateSetting('pilots.count_transfer_hours', false);

    // Let's create two ranks
    $rank = Rank::factory()->create([
        'name'         => 'New Pilot',
        'hours'        => 0,
        'auto_promote' => true,
    ]);

    $rank2 = Rank::factory()->create([
        'name'                => 'Junior First Officer',
        'hours'               => 10,
        'auto_promote'        => true,
        'auto_approve_acars'  => true,
        'auto_approve_manual' => true,
    ]);

    $aircraft = Aircraft::factory()->create();

    $user = User::factory()->create([
        'flights'     => 0,
        'flight_time' => 0,
        'rank_id'     => $rank->id,
    ]);

    // Submit two PIREPs
    $pireps = Pirep::factory()->count(2)->create([
        'airline_id'  => $user->airline_id,
        'aircraft_id' => $aircraft->id,
        'user_id'     => $user->id,
        // 360min == 6 hours, rank should bump up
        'flight_time' => 360,
    ]);

    $flight_time_initial = $aircraft->flight_time;

    foreach ($pireps as $pirep) {
        $pirepSvc->create($pirep);
        $pirepSvc->accept($pirep);
    }

    $pilot = User::find($user->id);
    $last_pirep = Pirep::where('id', $pilot->last_pirep_id)->first();

    // Make sure rank went up
    expect($pilot->rank_id)->toBeGreaterThan($user->rank_id)
        ->and($pilot->curr_airport_id)->toEqual($last_pirep->arr_airport_id)
        ->and($pilot->flights)->toEqual(2);

    $aircraft->refresh();
    $after_time = $flight_time_initial + 720;
    expect($aircraft->flight_time)->toEqual($after_time);

    //
    // Submit another PIREP, adding another 6 hours
    // it should automatically be accepted
    //
    $pirep = Pirep::factory()->create([
        'airline_id' => $user->airline_id,
        'user_id'    => $user->id,
        // 120min == 2 hours, currently at 9 hours
        // Rank bumps up at 10 hours
        'flight_time' => 120,
    ]);

    // Pilot should be at rank 2, where accept should be automatic
    $pirepSvc->create($pirep);
    $pirepSvc->submit($pirep);

    $pilot->refresh();

    expect($pilot->flights)->toEqual(3);

    $latest_pirep = Pirep::where('id', $pilot->last_pirep_id)->first();

    // Make sure PIREP was auto updated
    expect($latest_pirep->state)->toEqual(PirepState::ACCEPTED);

    // Make sure latest PIREP was updated
    $this->assertNotEquals($last_pirep->id, $latest_pirep->id);
});

test('user auto accept pireps flag accepts the pirep', function (): void {
    $pirepSvc = app(PirepService::class);

    // Rank has neither auto-approve set, so only the user flag can accept this
    $user = User::factory()->create([
        'rank_id'            => Rank::factory()->create()->id,
        'auto_accept_pireps' => true,
    ]);

    $pirep = Pirep::factory()->create([
        'airline_id' => $user->airline_id,
        'user_id'    => $user->id,
        'source'     => PirepSource::MANUAL,
        'state'      => PirepState::PENDING,
    ]);

    $pirepSvc->create($pirep);
    $pirepSvc->submit($pirep);

    expect($pirep->refresh()->state)->toEqual(PirepState::ACCEPTED);
});

test('user without auto accept pireps flag stays pending', function (): void {
    $pirepSvc = app(PirepService::class);

    $user = User::factory()->create([
        'rank_id'            => Rank::factory()->create()->id,
        'auto_accept_pireps' => false,
    ]);

    $pirep = Pirep::factory()->create([
        'airline_id' => $user->airline_id,
        'user_id'    => $user->id,
        'source'     => PirepSource::MANUAL,
        'state'      => PirepState::PENDING,
    ]);

    $pirepSvc->create($pirep);
    $pirepSvc->submit($pirep);

    expect($pirep->refresh()->state)->toEqual(PirepState::PENDING);
});

test('pilot dont change rank', function (): void {
    $pirepSvc = app(PirepService::class);

    $rank = Rank::factory()->create([
        'hours'        => 15,
        'auto_promote' => false,
    ]);

    // Set the user to the above rank, non-promote, they shouldn't bump down
    $user = User::factory()->create([
        'flights'     => 0,
        'flight_time' => 0,
        'rank_id'     => $rank->id,
    ]);

    // Submit two PIREPs
    $pirep = Pirep::factory()->create([
        'airline_id'  => $user->airline_id,
        'aircraft_id' => 1,
        'user_id'     => $user->id,
        'flight_time' => 10 * 60, // 10 hours, eligible for Junior First Officer
    ]);

    $pirepSvc->create($pirep);
    $pirepSvc->accept($pirep);

    $pilot = User::find($user->id);

    // Make sure rank didn't change
    expect($pilot->rank_id)->toEqual($rank->id);
});

test('pilot stats incr with transfer hours', function (): void {
    $pirepSvc = app(PirepService::class);
    updateSetting('pilots.count_transfer_hours', true);

    // Let's create two ranks
    $rank = Rank::factory()->create([
        'name'         => 'New Pilot',
        'hours'        => 0,
        'auto_promote' => true,
    ]);

    $rank2 = Rank::factory()->create([
        'name'               => 'Junior First Officer',
        'hours'              => 10,
        'auto_promote'       => true,
        'auto_approve_acars' => true,
    ]);

    $user = User::factory()->create([
        'flights'       => 0,
        'flight_time'   => 0,
        'transfer_time' => 720,
        'rank_id'       => $rank->id,
    ]);

    $aircraft = Aircraft::factory()->create();

    // Submit two PIREPs
    // 1 hour flight times, but the rank should bump up because of the transfer hours
    $pireps = Pirep::factory()->count(2)->create([
        'airline_id'  => $user->airline_id,
        'aircraft_id' => $aircraft->id,
        'user_id'     => $user->id,
        'flight_time' => 60,
    ]);

    foreach ($pireps as $pirep) {
        $pirepSvc->create($pirep);
        $pirepSvc->accept($pirep);
    }

    $pilot = User::find($user->id);
    $last_pirep = $pilot->last_pirep;
    expect($last_pirep->id)->toEqual($pilot->last_pirep_id);

    // Make sure rank went up
    expect($pilot->rank_id)->toBeGreaterThan($user->rank_id);

    // Check the aircraft
    $aircraft->refresh();
    expect($aircraft->flight_time)->toEqual(120);

    // Reset the aircraft flight time
    $aircraft->update([
        'flight_time' => 10,
    ]);

    // Recalculate the status
    /** @var AircraftService $aircraftSvc */
    $aircraftSvc = app(AircraftService::class);
    $aircraftSvc->recalculateStats();

    $aircraft->refresh();
    expect($aircraft->flight_time)->toEqual(120);
});

test('pilot status change', function (): void {
    $pirepSvc = app(PirepService::class);
    $user = User::factory()->create([
        'state' => UserState::ON_LEAVE,
    ]);

    // Submit two PIREPs
    // 1 hour flight times, but the rank should bump up because of the transfer hours
    /** @var Pirep $pirep */
    $pirep = Pirep::factory()->create([
        'airline_id' => $user->airline_id,
        'user_id'    => $user->id,
    ]);

    $pirepSvc->create($pirep);
    $pirepSvc->submit($pirep);

    /** @var User $user */
    $user = User::find($user->id);
    expect($user->state)->toEqual(UserState::ACTIVE);
});

test('duplicate pireps', function (): void {
    $pirepSvc = app(PirepService::class);
    $user = User::factory()->create();
    $pirep = Pirep::factory()->create([
        'user_id' => $user->id,
    ]);

    // This should find itself...
    $dupe_pirep = $pirepSvc->findDuplicate($pirep);
    $this->assertNotFalse($dupe_pirep);
    expect($dupe_pirep->id)->toEqual($pirep->id);

    /**
     * Create a PIREP outside of the check time interval
     */
    $minutes = setting('pireps.duplicate_check_time') + 1;
    $pirep = Pirep::factory()->create([
        'created_at' => Carbon::now('UTC')->subMinutes($minutes)->toDateTimeString(),
    ]);

    // This should find itself...
    $dupe_pirep = $pirepSvc->findDuplicate($pirep);
    expect($dupe_pirep)->toBeFalse();
});

test('prefile clears stale acars data when reusing a duplicate pirep', function (): void {
    // An un-closed leg reused as a duplicate must not bleed its old track/logs
    // into the restarted flight.
    $pirep = createPirep();
    apiAs($pirep->user);

    $payload = $pirep->toArray();
    $payload = transformData($payload);

    // First leg: prefiled, never filed or cancelled.
    $response = $this->post('/api/pireps/prefile', $payload);
    $response->assertStatus(200);

    $pirep_id = $response->json()['data']['id'];

    // Give it a track and a log entry, plus a planned route that must survive.
    Acars::factory()->create(['pirep_id' => $pirep_id, 'type' => AcarsType::FLIGHT_PATH]);
    Acars::factory()->create(['pirep_id' => $pirep_id, 'type' => AcarsType::LOG]);
    Acars::factory()->create(['pirep_id' => $pirep_id, 'type' => AcarsType::ROUTE]);

    $stale = fn (): int => Acars::where('pirep_id', $pirep_id)
        ->whereIn('type', [AcarsType::FLIGHT_PATH, AcarsType::LOG])
        ->count();

    expect($stale())->toBe(2);

    // Restart the same flight: prefile reuses the in-progress PIREP...
    $response = $this->post('/api/pireps/prefile', $payload);
    $response->assertStatus(200);

    expect($response->json()['data']['id'])->toEqual($pirep_id);

    // ...with its stale track and logs cleared, but the planned route intact.
    expect($stale())->toBe(0);
    expect(Acars::where('pirep_id', $pirep_id)->where('type', AcarsType::ROUTE)->count())->toBe(1);
});

test('prefile does not reuse a filed pirep within the duplicate window', function (): void {
    $pirep = createPirep();
    apiAs($pirep->user);

    $payload = $pirep->toArray();
    $payload = transformData($payload);

    // First leg: prefiled, flown and filed.
    $response = $this->post('/api/pireps/prefile', $payload);
    $response->assertStatus(200);

    $filed_id = $response->json()['data']['id'];

    Acars::factory()->create(['pirep_id' => $filed_id, 'type' => AcarsType::FLIGHT_PATH]);
    Acars::factory()->create(['pirep_id' => $filed_id, 'type' => AcarsType::LOG]);

    $response = $this->post('/api/pireps/'.$filed_id.'/file', [
        'flight_time' => 130,
        'fuel_used'   => 8000.19,
        'distance'    => 400,
    ]);
    $response->assertStatus(200);

    $filed = Pirep::find($filed_id);
    $filed_status = $filed->status;
    expect($filed->state)->toEqual(PirepState::PENDING);

    // Start the same leg again inside the duplicate window: a new PIREP.
    $response = $this->post('/api/pireps/prefile', $payload);
    $response->assertStatus(200);

    expect($response->json()['data']['id'])->not->toEqual($filed_id);

    // The filed PIREP keeps its state, status, track and logs.
    $filed->refresh();
    expect($filed->state)->toEqual(PirepState::PENDING)
        ->and($filed->status)->toEqual($filed_status)
        ->and(Acars::where('pirep_id', $filed_id)
            ->whereIn('type', [AcarsType::FLIGHT_PATH, AcarsType::LOG])
            ->count())->toBe(2);
});

test('in-progress duplicate check skips closed pireps', function (PirepState $state, bool $matches): void {
    $pirepSvc = app(PirepService::class);
    $pirep = Pirep::factory()->create(['state' => $state]);

    $dupe_pirep = $pirepSvc->findDuplicate($pirep, inProgressOnly: true);

    if ($matches) {
        expect($dupe_pirep)->not->toBeFalse()
            ->and($dupe_pirep->id)->toEqual($pirep->id);
    } else {
        expect($dupe_pirep)->toBeFalse();
    }
})->with([
    'in progress' => [PirepState::IN_PROGRESS, true],
    'paused'      => [PirepState::PAUSED, true],
    'pending'     => [PirepState::PENDING, false],
    'accepted'    => [PirepState::ACCEPTED, false],
    'rejected'    => [PirepState::REJECTED, false],
    'cancelled'   => [PirepState::CANCELLED, false],
    'draft'       => [PirepState::DRAFT, false],
]);

test('cancel via api', function (): void {
    $pirep = createPirep();

    apiAs($pirep->user);

    $pirep = $pirep->toArray();
    $pirep = transformData($pirep);

    $uri = '/api/pireps/prefile';
    $response = $this->post($uri, $pirep);
    $response->assertStatus(200);

    $pirep_id = $response->json()['data']['id'];

    $uri = '/api/pireps/'.$pirep_id.'/acars/position';
    $acars = Acars::factory()->make()->toArray();
    $acars = transformData($acars);

    $response = $this->post($uri, [
        'positions' => [$acars],
    ]);

    $response->assertStatus(200);

    // Cancel it
    $uri = '/api/pireps/'.$pirep_id.'/cancel';
    $response = $this->delete($uri, $acars);
    $response->assertStatus(200);

    // Should get a 400 when posting an ACARS update
    $uri = '/api/pireps/'.$pirep_id.'/acars/position';
    $acars = Acars::factory()->make()->toArray();

    $response = $this->post($uri, $acars);
    $response->assertStatus(400);
});

test('pirep bid removed', function (): void {
    updateSetting('operations.block_aircraft', false);
    $bidSvc = app(BidService::class);
    $pirepSvc = app(PirepService::class);

    $user = User::factory()->create([
        'flight_time' => 0,
    ]);

    $flight = Flight::factory()->create([
        'route_code' => null,
        'route_leg'  => null,
    ]);

    $bidSvc->addBid($flight, $user);

    $pirep = Pirep::factory()->create([
        'user_id'       => $user->id,
        'airline_id'    => $flight->airline_id,
        'flight_id'     => $flight->id,
        'flight_number' => $flight->flight_number,
    ]);

    $pirep = $pirepSvc->create($pirep, []);

    $pirepSvc->submit($pirep);

    $user_bid = Bid::where([
        'user_id'   => $user->id,
        'flight_id' => $flight->id,
    ])->first();

    expect($user_bid)->toBeNull();
});

test('pirep create returns not found for missing flight', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/pireps/create?flight_id=INVALID')
        ->assertNotFound();
});

test('manual PIREP filing can be disabled', function (): void {
    updateSetting('pireps.disable_manual', true);
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('frontend.pireps.create'))
        ->assertStatus(405);

    $this->post(route('frontend.pireps.store'))
        ->assertStatus(405);
});

test('manual PIREP filing links are hidden when disabled', function (): void {
    updateSetting('pireps.disable_manual', true);
    updateSetting('general.theme', 'seven');
    $user = User::factory()->create();
    Flight::factory()->create();

    $this->actingAs($user)
        ->get(route('frontend.pireps.index'))
        ->assertOk()
        ->assertDontSee(route('frontend.pireps.create'))
        ->assertDontSee(__('pireps.file_new_pirep'));

    $this->get(route('frontend.dashboard.index'))
        ->assertOk()
        ->assertDontSee(__('dashboard.fileonenow'));

    $this->get(route('frontend.flights.index'))
        ->assertOk()
        ->assertDontSee(__('pireps.new_pirep'));
});

test('pirep progress percent', function (): void {
    updateSetting('units.distance', 'km');

    $user = User::factory()->create();

    $pirep = Pirep::factory()->create([
        'user_id'             => $user->id,
        'distance'            => 100,
        'planned_distance'    => 200,
        'flight_time'         => 60,
        'planned_flight_time' => 90,
    ]);

    $progress = $pirep->progress_percent;
    expect($progress)->toEqual(50);

    $pirep->planned_distance = null;
    $progress = $pirep->progress_percent;
    expect($progress)->toEqual(100);

    $pirep->planned_distance = 0;
    $progress = $pirep->progress_percent;
    expect($progress)->toEqual(100);
});

test('notification formatting', function (): void {
    updateSetting('units.distance', 'km');

    /** @var User $user */
    $user = User::factory()->create();

    /** @var Pirep $pirep */
    $pirep = Pirep::factory()->create([
        'user_id'             => $user->id,
        'distance'            => 100,
        'planned_distance'    => 200,
        'flight_time'         => 60,
        'planned_flight_time' => 90,
    ]);

    $notifiable = app(PublicBroadcast::class);

    // PirepStatusChanged reports the flown distance and the planned one.
    $fields = discordEmbedFields(new PirepStatusChanged($pirep)->toDiscord($notifiable));
    expect($fields['Flight Time'])->toEqual('1h 0m')
        ->and($fields['Distance'])->toEqual('185.2/370.4 km');

    // PirepFiled reports only the flown distance.
    $fields = discordEmbedFields(new App\Notifications\Messages\Broadcast\PirepFiled($pirep)->toDiscord($notifiable));
    expect($fields['Flight Time'])->toEqual('1h 0m')
        ->and($fields['Distance'])->toEqual('185.2 km');
});

test('diversion handler', function (): void {
    updateSetting('pireps.handle_diversion', true);
    updateSetting('notifications.discord_pirep_diverted', true);

    Notification::fake();

    $pirepSvc = app(PirepService::class);

    $user = User::factory()->create();

    $originalArrivalAirport = Airport::factory()->create();

    $diversionAirport = Airport::factory()->create();

    $aircraft = Aircraft::factory()->create();

    $pirep = Pirep::factory()->create([
        'user_id'        => $user->id,
        'aircraft_id'    => $aircraft->id,
        'arr_airport_id' => $originalArrivalAirport->id,
    ]);

    $pirepSvc->create($pirep, [
        [
            'name'   => 'Diversion Airport',
            'value'  => $diversionAirport->id,
            'source' => PirepFieldSource::ACARS,
        ],
    ]);

    $pirepSvc->submit($pirep);

    $pirep = Pirep::find($pirep->id);
    expect($pirep->arr_airport_id)->toEqual($diversionAirport->id)
        ->and($pirep->alt_airport_id)->toEqual($originalArrivalAirport->id)
        ->and($pirep->notes)->toContain('DIVERTED FROM '.$originalArrivalAirport->id.' TO '.$diversionAirport->id)
        ->and($pirep->flight_id)->toBeNull()
        ->and($pirep->route_leg)->toBeNull();

    $user->refresh();
    $aircraft->refresh();

    expect($user->curr_airport_id)->toEqual($diversionAirport->id)
        ->and($aircraft->airport_id)->toEqual($diversionAirport->id);

    Notification::assertSentTo([app(PublicBroadcast::class)], PirepDiverted::class);
});

test('a diversion fires the PirepDiverted event', function (): void {
    updateSetting('pireps.handle_diversion', true);
    Event::fake([App\Events\PirepDiverted::class]);

    $pirepSvc = app(PirepService::class);
    $pirep = Pirep::factory()->create(['aircraft_id' => Aircraft::factory()]);
    $pirepSvc->create($pirep, [
        ['name' => 'Diversion Airport', 'value' => Airport::factory()->create()->id, 'source' => PirepFieldSource::ACARS],
    ]);
    $pirepSvc->submit($pirep);

    Event::assertDispatched(App\Events\PirepDiverted::class, fn (App\Events\PirepDiverted $event): bool => $event->pirep->id === $pirep->id);
});

/*
// TODO: Move this into the vmsacars tests
test('diversion handler reuses matching reposition flight and attaches subfleet', function (): void {
    updateSetting('pireps.handle_diversion', true);

    Schema::create('vmsacars_config', function (Blueprint $table): void {
        $table->string('id')->primary();
        $table->string('value')->nullable();
    });

    DB::table('vmsacars_config')->insert([
        'id'    => 'disable_free_flights',
        'value' => '1',
    ]);

    $pirepSvc = app(PirepService::class);

    $airline = Airline::factory()->create();
    $departureAirport = Airport::factory()->create();
    $originalArrivalAirport = Airport::factory()->create();
    $diversionAirport = Airport::factory()->create();
    $subfleet = Subfleet::factory()->create(['airline_id' => $airline->id]);
    $aircraft = Aircraft::factory()->create([
        'subfleet_id' => $subfleet->id,
        'airport_id'  => $departureAirport->id,
    ]);
    $user = User::factory()->create([
        'airline_id'      => $airline->id,
        'curr_airport_id' => $departureAirport->id,
    ]);
    $flight = Flight::factory()->create([
        'airline_id'     => $airline->id,
        'dpt_airport_id' => $departureAirport->id,
        'arr_airport_id' => $originalArrivalAirport->id,
        'callsign'       => 'TST6',
        'flight_number'  => 6000,
    ]);
    $flight->subfleets()->syncWithoutDetaching([$subfleet->id]);

    $repositionFlight = Flight::factory()->create([
        'airline_id'     => $airline->id,
        'flight_number'  => $flight->flight_number,
        'callsign'       => $flight->callsign,
        'route_code'     => PirepPhase::DIVERTED,
        'dpt_airport_id' => $diversionAirport->id,
        'arr_airport_id' => $originalArrivalAirport->id,
        'user_id'        => $user->id,
    ]);

    $pirep = Pirep::factory()->create([
        'airline_id'     => $airline->id,
        'user_id'        => $user->id,
        'aircraft_id'    => $aircraft->id,
        'flight_id'      => $flight->id,
        'flight_number'  => $flight->flight_number,
        'dpt_airport_id' => $departureAirport->id,
        'arr_airport_id' => $originalArrivalAirport->id,
    ]);

    $pirepSvc->create($pirep, [
        [
            'name'   => 'Diversion Airport',
            'value'  => $diversionAirport->id,
            'source' => PirepFieldSource::ACARS,
        ],
    ]);

    $pirepSvc->submit($pirep);

    $matchingFlights = Flight::query()->where([
        'airline_id'     => $airline->id,
        'flight_number'  => $flight->flight_number,
        'callsign'       => $flight->callsign,
        'route_code'     => PirepPhase::DIVERTED,
        'dpt_airport_id' => $diversionAirport->id,
        'arr_airport_id' => $originalArrivalAirport->id,
        'user_id'        => $user->id,
    ])->get();

    expect($matchingFlights)->toHaveCount(1)
        ->and($repositionFlight->fresh()->subfleets->pluck('id')->all())->toBe([$subfleet->id]);
});*/

it('redirects the seven PIREP page to the list when the PIREP does not exist', function (): void {
    $this->actingAs(User::factory()->create())
        ->get('/pireps/does-not-exist')
        ->assertRedirect(route('frontend.pireps.index'));
});

it('keeps an accepted PIREP unchanged in the web form', function (string $submit): void {
    $user = User::factory()->create();
    $pirep = Pirep::factory()->create(['user_id' => $user->id, 'state' => PirepState::ACCEPTED]);
    $before = $pirep->fresh()->getAttributes();

    $this->actingAs($user)->put(route('frontend.pireps.update', $pirep->id), [
        'airline_id'     => $pirep->airline_id,
        'flight_number'  => 100,
        'dpt_airport_id' => $pirep->dpt_airport_id,
        'arr_airport_id' => $pirep->arr_airport_id,
        'hours'          => 1,
        'minutes'        => 0,
        'block_fuel'     => 100,
        'fuel_used'      => 50,
        'notes'          => 'changed',
        'submit'         => $submit,
    ])->assertRedirect(route('frontend.pireps.show', $pirep->id));

    expect($pirep->fresh()?->getAttributes())->toBe($before);
})->with(['save', 'delete', 'cancel']);
