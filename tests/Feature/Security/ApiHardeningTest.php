<?php

declare(strict_types=1);

use App\Enums\AcarsType;
use App\Enums\PirepState;
use App\Exceptions\Converters\GenericExceptionAbstract;
use App\Exceptions\PirepError;
use App\Models\Acars;
use App\Models\Aircraft;
use App\Models\Fare;
use App\Models\Pirep;
use App\Models\PirepComment;
use App\Models\PirepFare;
use App\Models\PirepFieldValue;
use App\Models\Subfleet;
use App\Models\User;
use App\Services\FareService;
use App\Services\GeoService;
use App\Services\PirepArchiveService;
use App\Services\PirepService;
use App\Support\Money;
use Laravel\Passport\Passport;
use Spatie\Permission\Models\Permission;

function pirepIn(PirepState $state, array $attrs = []): Pirep
{
    $pirep = createPirep(['flights' => 0, 'flight_time' => 0], ['state' => $state, ...$attrs]);
    $pirep->save();

    return $pirep;
}

function apiStaffWith(string ...$permissions): User
{
    $user = User::factory()->create();
    foreach ($permissions as $permission) {
        Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        $user->givePermissionTo($permission);
    }

    return $user;
}

it('recalculates finances only for an accepted PIREP', function (): void {
    $pirep = pirepIn(PirepState::PENDING);
    app(PirepArchiveService::class)->save($pirep);
    apiAs($pirep->user);
    $uri = '/api/pireps/'.$pirep->id.'/finances/recalculate';

    $this->post($uri)->assertStatus(400);
    expect($pirep->transactions()->count())->toBe(0);

    $pirep->update(['state' => PirepState::ACCEPTED]);
    $this->post($uri)->assertOk();

    apiAs(apiStaffWith('edit:pirep'));
    $this->post($uri)->assertOk();

    apiAs(User::factory()->create());
    $this->post($uri)->assertForbidden();
});

it('lets the pilot recalculate a PIREP that has its own prices', function (): void {
    $pirep = pirepIn(PirepState::ACCEPTED);
    $uri = '/api/pireps/'.$pirep->id.'/finances/recalculate';

    apiAs($pirep->user);
    $this->post($uri)->assertForbidden();

    apiAs(apiStaffWith('edit:pirep'));
    $this->post($uri)->assertOk();

    apiAs($pirep->user);
    $this->post($uri)->assertOk();
});

it("shows a PIREP's private data to its pilot and staff only", function (string $path): void {
    $pirep = pirepIn(PirepState::PENDING);
    $uri = '/api/pireps/'.$pirep->id.$path;

    apiAs(User::factory()->create());
    $this->get($uri)->assertForbidden();

    apiAs($pirep->user);
    $this->get($uri)->assertOk();

    apiAs(apiStaffWith('view:pirep'));
    $this->get($uri)->assertOk();
})->with(['/fields', '/finances', '/route', '/acars/position']);

it("keeps another pilot's lists and bids to the pilot and staff", function (): void {
    $pirep = pirepIn(PirepState::PENDING);
    $owner = $pirep->user_id;

    apiAs(User::factory()->create());
    $this->get('/api/user/pireps?id='.$owner)->assertForbidden();
    $this->get('/api/users/'.$owner.'/pireps')->assertForbidden();
    $this->get('/api/user/bids?id='.$owner)->assertForbidden();
    $this->get('/api/user/fleet?id='.$owner)->assertForbidden();
    $this->get('/api/users/'.$owner)->assertOk()->assertJsonMissingPath('data.bids');

    apiAs(apiStaffWith('view:user'));
    $this->get('/api/users/'.$owner.'/pireps')->assertOk()->assertJsonPath('data.0.id', $pirep->id);
});

it('shows a guest only PIREPs that are accepted or in the air', function (PirepState $state, bool $public): void {
    $pirep = pirepIn($state);
    $this->withoutVite();

    $api = $this->getJson('/api/pireps/'.$pirep->id);
    $track = $this->getJson('/api/pireps/'.$pirep->id.'/acars/geojson');
    $web = $this->get(route('frontend.pireps.show', [$pirep->id]));

    if ($public) {
        $api->assertOk();
        $track->assertOk();
        $web->assertOk();
    } else {
        $api->assertUnauthorized();
        $track->assertUnauthorized();
        $web->assertRedirect();
    }
})->with([
    'accepted'    => [PirepState::ACCEPTED, true],
    'in progress' => [PirepState::IN_PROGRESS, true],
    'pending'     => [PirepState::PENDING, false],
    'rejected'    => [PirepState::REJECTED, false],
]);

it('shortens the comment author name', function (): void {
    $pirep = pirepIn(PirepState::PENDING);
    $author = User::factory()->create(['name' => 'Jane Longsurname']);
    PirepComment::create(['pirep_id' => $pirep->id, 'user_id' => $author->id, 'comment' => 'x']);

    apiAs($pirep->user);
    $this->get('/api/pireps/'.$pirep->id.'/comments')->assertJsonPath('data.0.user.name', $author->name_private);
});

it('ignores server owned columns and checks the aircraft being asked for', function (): void {
    updateSetting('operations.restrict_aircraft_to_rank', true);
    $pirep = pirepIn(PirepState::IN_PROGRESS);
    $allowed = $pirep->aircraft_id;
    $other = Aircraft::factory()->create(['subfleet_id' => Subfleet::factory()->create()->id]);
    $created = $pirep->fresh()->created_at;

    apiAs($pirep->user);
    $uri = '/api/pireps/'.$pirep->id;

    $this->put($uri.'/update', ['aircraft_id' => $other->id]);
    expect($pirep->fresh()->aircraft_id)->toBe($allowed);

    $this->put($uri.'/update', ['created_at' => '2020-01-01 00:00:00', 'submitted_at' => '2020-01-01 00:00:00', 'source' => 0, 'score' => 90])
        ->assertOk();
    $fresh = $pirep->fresh();
    expect($fresh->created_at->equalTo($created))->toBeTrue()
        ->and($fresh->submitted_at?->year)->not->toBe(2020)
        ->and($fresh->source)->toBe($pirep->source)
        ->and($fresh->score)->toBe(90);
});

it('moves impossible numbers to the nearest limit and lets signed ones be', function (): void {
    updateSetting('operations.advanced_fuel', false);
    $pirep = pirepIn(PirepState::IN_PROGRESS);
    apiAs($pirep->user);
    $uri = '/api/pireps/'.$pirep->id;

    $this->postJson($uri.'/file', ['distance' => 50, 'flight_time' => 'x'])->assertStatus(400)->assertSee('flight_time');

    $this->postJson($uri.'/acars/positions', ['positions' => [['lat' => 1, 'lon' => 1, 'altitude' => -100, 'vs' => -900]]])
        ->assertOk();
    $position = Acars::where('pirep_id', $pirep->id)->sole();
    expect($position->altitude_msl)->toEqual(-100)->and($position->vs)->toEqual(-900);

    $this->put($uri.'/update', ['distance' => 57184, 'flight_time' => -5])->assertOk();
    expect($pirep->fresh()->distance->internal())->toEqual(50000)
        ->and($pirep->fresh()->flight_time)->toBe(0);

    $this->postJson($uri.'/file', [
        'distance'     => 50,
        'flight_time'  => 20000,
        'block_fuel'   => 5_000_000,
        'fuel_used'    => -500,
        'landing_rate' => -300,
    ])->assertOk();
    app(PirepService::class)->accept($pirep->fresh());

    $filed = $pirep->fresh();
    expect($filed->state)->toBe(PirepState::ACCEPTED)
        ->and($filed->flight_time)->toBe(10080)
        ->and($filed->fuel_used->internal())->toEqual(-500)
        ->and($filed->landing_rate)->toEqual(-300)
        ->and($filed->aircraft->fuel_onboard->internal())->toEqual(999_999)
        ->and($filed->transactions()->where('memo', 'like', 'Fuel Cost%')->sum('debit'))->toEqual(0);
});

it('refuses a bad row and an oversized batch', function (string $type, array $row, string $bad): void {
    $pirep = pirepIn(PirepState::IN_PROGRESS);
    apiAs($pirep->user);
    $uri = '/api/pireps/'.$pirep->id.'/acars/'.$type;

    $this->postJson($uri, [$type => [$row, array_diff_key($row, [$bad => 1])]])
        ->assertStatus(400)->assertSee($type.'.1.'.$bad);
    $this->postJson($uri, [$type => array_fill(0, 20001, $row)])->assertStatus(400);
    $this->get('/api/status')->assertHeader('X-RateLimit-Limit');
})->with([
    'positions' => ['positions', ['lat' => 1, 'lon' => 1], 'lon'],
    'logs'      => ['logs', ['log' => 'Gear up'], 'log'],
]);

it('never counts more passengers than seats', function (): void {
    $pirep = pirepIn(PirepState::PENDING);
    $fare = Fare::factory()->create(['capacity' => 10]);
    $pirep->aircraft->subfleet->fares()->attach($fare->id);

    app(FareService::class)->saveToPirep($pirep->fresh(), [new PirepFare(['fare_id' => $fare->id, 'count' => 999])]);

    expect(PirepFare::where('pirep_id', $pirep->id)->value('count'))->toBe(10);
});

it('looks up fleet aircraft by the supported columns only', function (): void {
    $aircraft = Aircraft::factory()->create(['status' => 'A']);
    apiAs(User::factory()->create());

    $this->get('/api/fleet/aircraft/A?type=status')->assertNotFound();
    $this->get('/api/fleet/aircraft/'.$aircraft->registration.'?type=registration')->assertOk();
});

it('saves a route point that carries an id, altitude and unknown keys', function (): void {
    $pirep = pirepIn(PirepState::IN_PROGRESS);
    apiAs($pirep->user);

    $this->post('/api/pireps/'.$pirep->id.'/route', ['route' => [
        ['id' => 'abc123', 'name' => 'WPT', 'order' => 1, 'lat' => 1, 'lon' => 1, 'altitude' => 900, 'nope' => 1],
    ]])->assertOk();

    expect(Acars::where('pirep_id', $pirep->id)->value('altitude_msl'))->toEqual(900);
});

it('shows route point names in map popups as plain text', function (): void {
    $pirep = pirepIn(PirepState::PENDING);
    Acars::create(['pirep_id' => $pirep->id, 'type' => AcarsType::ROUTE, 'name' => '<b>WPT</b>', 'order' => 1, 'lat' => 1, 'lon' => 1]);

    $geo = json_encode(app(GeoService::class)->pirepGeoJson($pirep->fresh()), JSON_UNESCAPED_SLASHES);
    $popups = implode(' ', data_get(json_decode($geo, true), '*.features.*.properties.popup'));

    expect($popups)->toContain('&lt;b&gt;')->not->toContain('<b>');
});

it('counts a PIREP once however often it is accepted, rejected or filed', function (): void {
    $svc = app(PirepService::class);
    $pirep = pirepIn(PirepState::PENDING, ['flight_time' => 60]);
    $pilot = $pirep->user;
    $stale = Pirep::find($pirep->id);

    $svc->accept($pirep);
    $svc->accept($stale);
    expect($pilot->fresh()->flights)->toBe(1)
        ->and($pilot->fresh()->flight_time)->toBe(60);

    $stale = Pirep::find($pirep->id);
    $svc->reject($pirep);
    $svc->reject($stale);

    expect($pilot->fresh()->flights)->toBe(0);

    $svc->accept(Pirep::find($pirep->id));
    $svc->delete(Pirep::find($pirep->id));
    expect($pilot->fresh()->flights)->toBe(0)
        ->and($pilot->fresh()->flight_time)->toBe(0);

    // A copy loaded before the flight time was stored still takes off what was counted
    $late = pirepIn(PirepState::PENDING);
    $stale = Pirep::find($late->id);
    $late->update(['flight_time' => 120]);
    $svc->accept($late);
    $svc->delete($stale);

    expect($late->user->fresh()->flight_time)->toBe(0);

    $filing = pirepIn(PirepState::IN_PROGRESS);
    $stale = Pirep::find($filing->id);
    $svc->file($filing);
    expect(fn () => $svc->file($stale))->toThrow(PirepError::class);
});

it('keeps a cancelled PIREP cancelled when submit is pressed', function (): void {
    $pirep = pirepIn(PirepState::CANCELLED);

    $this->actingAs($pirep->user)->post(route('frontend.pireps.submit', [$pirep->id]));

    expect($pirep->fresh()->state)->toBe(PirepState::CANCELLED);
});

it('rounds money instead of cutting it', function (float $amount, int $cents): void {
    expect(Money::convertToSubunit($amount))->toBe($cents);
})->with([[0.29, 29], [1.15, 115], [-0.29, -29]]);

it('hides the text of an unexpected error unless debug is on', function (bool $debug): void {
    config(['app.debug' => $debug]);

    $message = new GenericExceptionAbstract(new RuntimeException('SQLSTATE detail'))->getMessage();

    expect($message)->toBe($debug ? 'SQLSTATE detail' : 'Internal server error');
})->with([true, false]);

it('returns custom fields to the pilot and PIREP staff only', function (): void {
    $pirep = pirepIn(PirepState::ACCEPTED);
    PirepFieldValue::create(['pirep_id' => $pirep->id, 'name' => 'Gate', 'slug' => 'gate', 'value' => 'gate-value-hidden', 'source' => 0]);
    $uri = '/api/pireps/'.$pirep->id;

    $this->getJson($uri)->assertOk()->assertDontSee('gate-value-hidden');

    // A token without pireps:read gets none, even the pilot's own
    Passport::actingAs($pirep->user, ['user:read']);
    $this->withHeader('Authorization', 'Bearer x')->getJson('/api/user/pireps')->assertOk()->assertDontSee('gate-value-hidden');
    apiAs($pirep->user);
    $this->getJson($uri)->assertJsonPath('data.fields.Gate', 'gate-value-hidden');
    $this->postJson($uri.'/update', ['fields' => array_fill(0, 201, 'x')])->assertStatus(400);
});

it('counts requests against every credential sent', function (): void {
    $user = User::factory()->create();
    $call = fn (string $bearer) => $this->getJson('/api/user', ['x-api-key' => $user->api_key, 'Authorization' => 'Bearer '.$bearer]);

    $first = (int) $call('one')->headers->get('X-RateLimit-Remaining');
    expect((int) $call('two')->headers->get('X-RateLimit-Remaining'))->toBeLessThan($first);
});
