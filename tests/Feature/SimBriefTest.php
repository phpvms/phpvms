<?php

use App\Enums\AcarsType;
use App\Enums\FareType;
use App\Enums\UserState;
use App\Models\Acars;
use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\Flight;
use App\Models\Pirep;
use App\Models\Rank;
use App\Models\SimBrief;
use App\Models\Subfleet;
use App\Models\User;
use App\Services\PirepService;
use App\Services\SimBriefService;
use App\Support\Dto\SimBriefOfp\SimBriefOfpTlr;
use App\Support\Utils;
use Carbon\Carbon;

/**
 * @param array $attrs Additional user attributes
 *
 * @throws Exception
 */
function createUserData(array $attrs = []): array
{
    $subfleet = Subfleet::factory()->hasAircraft(2)->create();
    $rank = Rank::factory()->hasAttached($subfleet)->create();

    /** @var User $user */
    $user = User::factory()->create(array_merge([
        'flight_time' => 1000,
        'rank_id'     => $rank->id,
        'state'       => UserState::ACTIVE,
    ], $attrs));

    return [
        'subfleet' => $subfleet,
        'aircraft' => $subfleet->aircraft,
        'user'     => $user,
    ];
}

/**
 * Load SimBrief
 */
function loadSimBrief(User $user, Aircraft $aircraft, array $fares = [], ?string $flight_id = null): SimBrief
{
    if (in_array($flight_id, [null, '', '0'], true)) {
        $flight_id = 'FLIGHT_ID_1';
    }

    /** @var Flight $flight */
    $flight = Flight::factory()->create([
        'id'             => $flight_id,
        'dpt_airport_id' => 'OMAA',
        'arr_airport_id' => 'OMDB',
    ]);

    return downloadOfp($user, $flight, $aircraft, $fares);
}

/**
 * Download an OFP file
 */
function downloadOfp(User $user, $flight, $aircraft, array $fares): ?SimBrief
{

    Illuminate\Support\Facades\Http::fake([
        'simbrief.com/*' => Http::response(readDataFile('simbrief/briefing.json'), 200, ['Content-Type' => 'application/json']),
    ]);

    return app(SimBriefService::class)->downloadOfp($user, 'static_id', Utils::generateNewId(), $flight->id, $aircraft->id, $fares);
}

test('parses an OFP with an empty TLR takeoff/landing section', function (): void {
    // SimBrief omits the takeoff/landing report for some airframes and routes,
    // returning empty nodes. The DTO must tolerate that instead of failing to
    // construct the required takeoff/landing sub-objects.
    $tlr = SimBriefOfpTlr::from(['takeoff' => [], 'landing' => []]);

    expect($tlr->takeoff)->toBeNull()
        ->and($tlr->landing)->toBeNull();

    expect(fn (): SimBriefOfpTlr => SimBriefOfpTlr::from([]))->not->toThrow(Exception::class);
});

test('parses a landing runway with no performance figures', function (): void {
    // Verbatim from a real OFP (KRAL, a 2850 ft strip the airframe cannot use):
    // SimBrief sends '' rather than a number for such a runway, and an empty
    // string will not coerce to int. One of them used to abort hydration of the
    // entire OFP with a TypeError on max_weight_dry.
    $tlr = SimBriefOfpTlr::from([
        'takeoff' => [],
        'landing' => [
            'conditions' => [
                'airport_icao'      => 'KRAL',
                'planned_runway'    => '27',
                'planned_weight'    => '91894',
                'flap_setting'      => '30',
                'wind_direction'    => '346',
                'wind_speed'        => '0',
                'temperature'       => '23',
                'altimeter'         => '30.00',
                'surface_condition' => 'dry',
            ],
            'distance_dry' => [
                'weight'            => '92000',
                'flap_setting'      => '30',
                'brake_setting'     => 'MAX MAN',
                'reverser_credit'   => 'YES',
                'speeds_vref'       => '120',
                'actual_distance'   => '2610',
                'factored_distance' => '3483',
            ],
            'distance_wet' => [
                'weight'            => '92000',
                'flap_setting'      => '30',
                'brake_setting'     => 'MAX MAN',
                'reverser_credit'   => 'YES',
                'speeds_vref'       => '120',
                'actual_distance'   => '3669',
                'factored_distance' => '4700',
            ],
            'runway' => [
                [
                    'identifier'          => '16',
                    'length'              => '2850',
                    'length_tora'         => '2850',
                    'length_toda'         => '2850',
                    'length_asda'         => '2850',
                    'length_lda'          => '2850',
                    'elevation'           => '775',
                    'gradient'            => '-0.84',
                    'true_course'         => '179',
                    'magnetic_course'     => '167',
                    'headwind_component'  => '0',
                    'crosswind_component' => '0',
                    'ils_frequency'       => '',
                    'max_weight_dry'      => '',
                    'max_weight_wet'      => '',
                ],
            ],
        ],
    ]);

    $runway = $tlr->landing->runway[0];

    expect($runway->identifier)->toBe('16')
        ->and($runway->max_weight_dry)->toBe('')
        ->and($runway->max_weight_wet)->toBe('')
        // The numeric neighbours still coerce, so widening those two did not
        // quietly turn the rest of the runway into strings.
        ->and($runway->length)->toBe(2850)
        ->and($runway->elevation)->toBe(775)
        ->and($runway->gradient)->toBe(-0.84);
});

test('parses a takeoff runway with no other speed', function (): void {
    // Verbatim from a real OFP (EHAM, Phenom 300): SimBrief sends an empty node
    // as [] in its JSON, and the airframe has no speed beyond V1/VR/V2, so
    // speeds_other used to abort hydration of the entire OFP with a TypeError.
    $tlr = SimBriefOfpTlr::from([
        'takeoff' => [
            'conditions' => [
                'airport_icao'      => 'EHAM',
                'planned_runway'    => '24',
                'planned_weight'    => '7950',
                'wind_direction'    => '200',
                'wind_speed'        => '15',
                'temperature'       => '11',
                'altimeter'         => '1009',
                'surface_condition' => 'dry',
            ],
            'runway' => [
                [
                    'identifier'          => '04',
                    'length'              => '6627',
                    'length_tora'         => '6263',
                    'length_toda'         => '6460',
                    'length_asda'         => '6263',
                    'length_lda'          => '6627',
                    'elevation'           => '-13',
                    'gradient'            => '-0.02',
                    'true_course'         => '41',
                    'magnetic_course'     => '39',
                    'headwind_component'  => '-13',
                    'crosswind_component' => '5',
                    'ils_frequency'       => '',
                    'flap_setting'        => '1',
                    'thrust_setting'      => 'TOGA',
                    'bleed_setting'       => 'N/A',
                    'anti_ice_setting'    => 'OFF',
                    'flex_temperature'    => '',
                    'max_temperature'     => '50',
                    'max_weight'          => '8150',
                    'limit_code'          => 'A',
                    'limit_obstacle'      => [],
                    'speeds_v1'           => '104',
                    'speeds_vr'           => '104',
                    'speeds_v2'           => '116',
                    'speeds_v2_id'        => '2',
                    'speeds_other'        => [],
                    'speeds_other_id'     => [],
                    'thrust_value'        => [],
                    'thrust_value_id'     => [],
                    'distance_decide'     => '2069',
                    'distance_reject'     => '3786',
                    'distance_margin'     => '2477',
                    'distance_continue'   => '3669',
                ],
            ],
        ],
        'landing' => [],
    ]);

    $runway = $tlr->takeoff->runway[0];

    expect($runway->speeds_other)->toBe('')
        ->and($runway->speeds_other_id)->toBe('')
        ->and($runway->distance_decide)->toBe(2069)
        ->and($runway->limit_obstacle)->toBe([]);
});

test('read simbrief', function (): void {
    $userinfo = createUserData();
    $user = $userinfo['user'];
    $briefing = loadSimBrief($user, $userinfo['aircraft']->first(), []);

    expect($briefing->ofp_json_path)->not->toBeEmpty()
        ->and($briefing->ofp)->not->toBeNull();

    // Spot check reading of the files
    $files = $briefing->files;
    expect($files->count())->toEqual(67)
        ->and($files->firstWhere('name',
            'PDF Document')['url'])->toEqual('https://www.simbrief.com/ofp/flightplans/OMAAOMDB_PDF_1584226092.pdf');

    // Spot check reading of images
    $images = $briefing->images;
    expect($images->count())->toEqual(6)
        ->and($images->firstWhere('name',
            'Route')['url'])->toEqual('https://www.simbrief.com/ofp/uads/OMAAOMDB_UAD_1584226092_ROUTE.gif');

    $level = $briefing->ofp->general->initial_altitude;
    expect($level)->toEqual(9000);

    // Read the flight route
    $routeStr = $briefing->ofp->general->route;
    expect($routeStr)->toEqual('DCT BOMUP DCT LOVIM DCT RESIG DCT NODVI DCT OBMUK DCT LORID DCT '.
    'ORGUR DCT PEBUS DCT EMOPO DCT LOTUK DCT LAGTA DCT LOVOL');
});

test('api calls', function (): void {
    $userinfo = createUserData();
    $user = $userinfo['user'];

    apiAs($user);

    $aircraft = $userinfo['aircraft']->random();
    $briefing = loadSimBrief($user, $aircraft, [
        [
            'id'       => 100,
            'code'     => 'F',
            'name'     => 'Test Fare',
            'type'     => FareType::PASSENGER->value,
            'capacity' => 100,
            'count'    => 99,
        ],
    ]);

    // Check the flight API response
    $response = $this->get('/api/flights/'.$briefing->flight_id);
    $response->assertOk();

    $flight = $response->json('data');

    expect($flight['simbrief'])->not->toBeNull()
        ->and($flight['simbrief']['id'])->toEqual($briefing->id);

    $url = str_replace('http://', 'https://', $flight['simbrief']['url']);

    // The briefing URL is keyed by the flight ID, not the SimBrief primary key
    expect(str_ends_with($url, $briefing->flight_id.'/briefing'))->toBeTrue();

    // Retrieve the briefing via API, and then check the doctype. The ACARS client picks its
    // XML-vs-JSON parser off this header, so it has to be present on the response.
    $response = $this->get('/api/flights/'.$briefing->flight_id.'/briefing');
    $response->assertOk();
    $response->assertHeader('Content-Type', 'application/json');

    $json = $response->json();

    expect($json)->not->toBeEmpty();
});

test('user bid simbrief', function (): void {
    updateSetting('operations.block_aircraft', false);
    $fares = [
        [
            'id'       => 100,
            'code'     => 'F',
            'name'     => 'Test Fare',
            'type'     => FareType::PASSENGER,
            'capacity' => 100,
            'count'    => 99,
        ],
    ];

    $userinfo = createUserData();
    $user = $userinfo['user'];
    apiAs($user);
    $aircraft = $userinfo['aircraft']->random();
    loadSimBrief($user, $aircraft, $fares);

    // Add the flight to the bid and then
    $uri = '/api/user/bids';
    $data = ['flight_id' => 'FLIGHT_ID_1'];

    $this->put($uri, $data);

    // Retrieve it
    $body = $this->get($uri);
    $body = $body->json('data')[0];

    // Make sure Simbrief is there
    expect($body['flight']['simbrief']['id'])->not->toBeNull()
        ->and($body['flight']['simbrief']['id'])->not->toBeNull()
        ->and($body['flight']['simbrief']['subfleet']['fares'])->not->toBeNull();

    $subfleet = $body['flight']['simbrief']['subfleet'];
    expect($subfleet['fares'][0]['id'])->toEqual($fares[0]['id'])
        ->and($subfleet['fares'][0]['count'])->toEqual($fares[0]['count'])
        ->and($subfleet['aircraft'])->toHaveCount(1)
        ->and($subfleet['aircraft'][0]['id'])->toEqual($aircraft->id);

});

test('user bid simbrief doesnt leak', function (): void {
    updateSetting('bids.disable_flight_on_bid', false);
    updateSetting('operations.block_aircraft', false);
    $fares = [
        [
            'id'       => 100,
            'code'     => 'F',
            'name'     => 'Test Fare',
            'type'     => FareType::PASSENGER,
            'capacity' => 100,
            'count'    => 99,
        ],
    ];

    /** @var Flight $flight */
    $flight = Flight::factory()->create();

    // Create two briefings and make sure it doesn't leak
    $userinfo2 = createUserData();
    $user2 = $userinfo2['user'];
    downloadOfp($user2, $flight, $userinfo2['aircraft']->first(), $fares);

    $userinfo = createUserData();
    $user = $userinfo['user'];
    apiAs($user);

    $briefing = downloadOfp($user, $flight, $userinfo['aircraft']->first(), $fares);

    // Add the flight to the user's bids
    $uri = '/api/user/bids';
    $data = ['flight_id' => $flight->id];

    // add for both users
    apiAs($user2);
    $body = $this->put($uri, $data)->json('data');
    expect($body)->not->toBeEmpty();

    apiAs($user);
    $body = $this->put($uri, $data)->json('data');
    expect($body)->not->toBeEmpty();

    $body = $this->get('/api/user/bids');
    $body = $body->json('data')[0];

    // Make sure Simbrief is there
    expect($body['flight']['simbrief']['id'])->not->toBeNull()
        ->and($body['flight']['simbrief']['subfleet']['fares'])->not->toBeNull()
        ->and($briefing->id)->toEqual($body['flight']['simbrief']['id']);

    $subfleet = $body['flight']['simbrief']['subfleet'];
    expect($subfleet['fares'][0]['id'])->toEqual($fares[0]['id'])
        ->and($subfleet['fares'][0]['count'])->toEqual($fares[0]['count']);
});

test('attach to pirep', function (): void {
    $userinfo = createUserData();
    $user = $userinfo['user'];

    /** @var Pirep $pirep */
    $pirep = Pirep::factory()->create([
        'user_id'        => $user->id,
        'dpt_airport_id' => 'OMAA',
        'arr_airport_id' => 'OMDB',
    ]);

    $briefing = loadSimBrief($user, $userinfo['aircraft']->first(), [
        [
            'id'       => 100,
            'code'     => 'F',
            'name'     => 'Test Fare',
            'type'     => 'P',
            'capacity' => 100,
            'count'    => 99,
        ],
    ]);

    /** @var SimBriefService $sb */
    $sb = app(SimBriefService::class);
    $sb->attachSimbriefToPirep($pirep, $briefing);

    /*
     * Checks - ACARS entries for the route are loaded
     */
    $acars = Acars::where(['pirep_id' => $pirep->id, 'type' => AcarsType::ROUTE])->get();
    expect($acars->count())->toEqual(12);

    $fix = $acars->firstWhere('name', 'BOMUP');
    expect($fix['name'])->toEqual('BOMUP')
        ->and($fix['lat'])->toEqualWithDelta(24.484639, 0.00001)
        ->and($fix['lon'])->toEqualWithDelta(54.578444, 0.00001)
        ->and($fix['order'])->toEqual(1);

    $briefing->refresh();

    expect($briefing->flight_id)->toBeEmpty()
        ->and($briefing->pirep_id)->toEqual($pirep->id);
});

test('pirep api serializes a simbrief detached from its flight', function (): void {
    $userinfo = createUserData();
    $user = $userinfo['user'];

    apiAs($user);

    /** @var Pirep $pirep */
    $pirep = Pirep::factory()->create(['user_id' => $user->id]);

    $briefing = loadSimBrief($user, $userinfo['aircraft']->first());

    // Filing a PIREP attaches the OFP and drops its flight_id, then answers with the PIREP
    app(SimBriefService::class)->attachSimbriefToPirep($pirep, $briefing);

    $response = $this->get('/api/pireps/'.$pirep->id);
    $response->assertOk();

    expect($response->json('data.simbrief.id'))->toEqual($briefing->id)
        ->and($response->json('data.simbrief.url'))->toBeNull();
});

test('simbrief create form preloads selected airports', function (): void {
    Airport::factory()->create(['id' => 'OMAA', 'icao' => 'OMAA', 'name' => 'Abu Dhabi International']);
    Airport::factory()->create(['id' => 'OMDB', 'icao' => 'OMDB', 'name' => 'Dubai International']);

    $userinfo = createUserData();
    $user = $userinfo['user'];
    $briefing = loadSimBrief($user, $userinfo['aircraft']->first(), []);

    $response = $this->actingAs($user)->get('/pireps/create?sb_id='.$briefing->id);

    $response->assertOk()
        ->assertViewHas('airport_list', fn (array $airportList): bool => ($airportList[''] ?? null) === ''
            && ($airportList['OMAA'] ?? null) === 'OMAA - Abu Dhabi International'
            && ($airportList['OMDB'] ?? null) === 'OMDB - Dubai International'
            && count($airportList) === 3);
});

test('clear expired briefs', function (): void {
    $userinfo = createUserData();
    $user = $userinfo['user'];

    $sb_ignored = SimBrief::factory()->create([
        'user_id'    => $user->id,
        'flight_id'  => 'a_flight_id',
        'pirep_id'   => 'a_pirep_id',
        'created_at' => Carbon::now('UTC')->subDays(6),
    ]);

    SimBrief::factory()->create([
        'user_id'    => $user->id,
        'flight_id'  => 'a_flight_Id',
        'created_at' => Carbon::now('UTC')->subDays(6),
    ]);

    /** @var SimBriefService $sb */
    $sb = app(SimBriefService::class);
    $sb->removeExpiredEntries();

    $all_briefs = SimBrief::all();
    expect($all_briefs->count())->toEqual(1)
        ->and($all_briefs[0]->id)->toEqual($sb_ignored->id);
});

test('check_ofp refuses a request without the static id instead of failing', function (): void {
    // A browser still caching the pre-JSON simbrief.apiv1.js polls without static_id.
    $this->actingAs(User::factory()->create())
        ->getJson('/simbrief/check_ofp?'.http_build_query([
            'ofp_id'      => '1793190494_DEEF323BEE',
            'flight_id'   => 'flight',
            'aircraft_id' => '1',
        ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('static_id');
});

test("planned distance ignores another pilot's plan", function (): void {
    $other = createUserData();
    $plan = loadSimBrief($other['user'], $other['aircraft']->first());
    $flight = Flight::findOrFail($plan->flight_id);

    $pirep = app(PirepService::class)->create(Pirep::factory()->make([
        'user_id'   => User::factory(),
        'flight_id' => $flight->id,
    ]));

    expect($pirep->planned_distance->internal())->toEqual($flight->distance->internal());
});
