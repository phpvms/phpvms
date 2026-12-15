<?php

declare(strict_types=1);

require_once __DIR__.'/Airside/Ofp/Support.php';

use App\Enums\FlightType;
use App\Enums\PirepState;
use App\Filament\Forms\Components\AirportSelect;
use App\Http\Data\ActiveSectorData;
use App\Http\Data\PirepData;
use App\Http\Data\PirepListItemData;
use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\Flight;
use App\Models\Pirep;
use App\Models\Subfleet;
use App\Models\User;
use Igaster\LaravelTheme\Facades\Theme;
use Illuminate\Support\Facades\Http;

// An airport added from the catalog keeps the catalog's id, which is not its ICAO.
beforeEach(function (): void {
    $this->airport = Airport::factory()->create(['id' => 'okXYmcTgaLmK', 'icao' => 'VHHH', 'name' => 'Chek Lap Kok']);
});

function useSevenTheme(): void
{
    updateSetting('general.theme', 'seven');
    Theme::set('seven');
}

it('sends SimBrief the airport ICAO from the planning data', function (): void {
    $fixture = airsideOfpFixture();
    $fixture['flight']->update([
        'dpt_airport_id' => $this->airport->id,
        'arr_airport_id' => $this->airport->id,
        'alt_airport_id' => $this->airport->id,
    ]);
    $this->withoutVite();

    $response = $this->actingAs($fixture['user'])
        ->get('/ofp/planning?flight_id='.$fixture['flight']->id.'&aircraft_id='.$fixture['aircraft']->id)
        ->assertOk();

    preg_match('/<script type="application\/json">(.*?)<\/script>/s', $response->getContent(), $match);
    $fields = json_decode($match[1], true, flags: JSON_THROW_ON_ERROR)['providerFields'];

    expect([$fields['orig'], $fields['dest'], $fields['altn']])->toBe(['VHHH', 'VHHH', 'VHHH']);
});

it('posts the airport ICAO to SimBrief from the seven form', function (): void {
    useSevenTheme();
    updateSetting('simbrief.api_key', 'test-key');
    $subfleet = Subfleet::factory()->create();
    $aircraft = Aircraft::factory()->create(['subfleet_id' => $subfleet->id, 'airport_id' => $this->airport->id]);
    $flight = Flight::factory()->create([
        'dpt_airport_id' => $this->airport->id,
        'arr_airport_id' => $this->airport->id,
    ]);
    $flight->subfleets()->attach($subfleet);
    $user = User::factory()->create(['simbrief_username' => 'pilot', 'curr_airport_id' => $this->airport->id]);

    $this->actingAs($user)
        ->get(route('frontend.simbrief.generate', ['flight_id' => $flight->id, 'aircraft_id' => $aircraft->id]))
        ->assertOk()
        ->assertSee('<input name="orig" type="hidden" maxlength="8" value="VHHH">', false)
        ->assertSee('<input name="dest" type="hidden" maxlength="8" value="VHHH">', false);
});

it('opens the airport page by a generated id and by ICAO', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);

    $this->get(route('frontend.airports.show', ['id' => 'okXYmcTgaLmK']))
        ->assertOk()
        ->assertViewHas('airport', fn (Airport $airport): bool => $airport->is($this->airport));

    $this->get(route('frontend.airports.show', ['id' => 'vhhh']))
        ->assertOk()
        ->assertViewHas('airport', fn (Airport $airport): bool => $airport->is($this->airport));

    $kjfk = Airport::factory()->create(['id' => 'KJFK', 'icao' => 'KJFK']);
    $this->get(route('frontend.airports.show', ['id' => 'kjfk']))
        ->assertOk()
        ->assertViewHas('airport', fn (Airport $airport): bool => $airport->is($kjfk));
});

it('offers flight actions from the current airport in the seven flights table', function (): void {
    useSevenTheme();
    updateSetting('operations.only_flights_from_current', true);
    updateSetting('operations.only_show_flights_from_current', false);
    updateSetting('pilots.restrict_to_company', false);
    updateSetting('pireps.disable_manual', false);
    $flight = Flight::factory()->create(['dpt_airport_id' => $this->airport->id]);
    $user = User::factory()->create(['curr_airport_id' => $this->airport->id]);

    $this->actingAs($user)
        ->get(route('frontend.flights.index'))
        ->assertOk()
        ->assertSee(route('frontend.pireps.create').'?flight_id='.$flight->id, false);
});

it('does not offer a lookup result for an airport already stored under a generated id', function (): void {
    Http::preventStrayRequests();
    Http::fake([
        'api.phpvms.net/v2/airports/search*' => Http::response([
            ['icao' => 'VHHH', 'name' => 'Chek Lap Kok International Airport'],
        ]),
    ]);

    $results = AirportSelect::make('airport_id')
        ->airportRelationship('airport')
        ->getSearchResults('vhhh');

    expect($results)->toHaveKey('okXYmcTgaLmK')
        ->and($results)->not->toHaveKey('From Airport Lookup');
});

it('keeps the stored airport id in PIREP data when the airport row is missing', function (): void {
    $pirep = Pirep::factory()->create([
        'state'          => PirepState::IN_PROGRESS,
        'flight_type'    => FlightType::SCHED_PAX,
        'dpt_airport_id' => '',
        'arr_airport_id' => 'ZZZZ',
    ])->load(['airline', 'aircraft', 'dpt_airport', 'arr_airport', 'user']);

    expect(PirepListItemData::fromModel($pirep))
        ->dpt->toBe('')
        ->arr->toBe('ZZZZ')
        ->and(PirepData::fromModel($pirep)->dpt)->toBe('')
        ->and(ActiveSectorData::fromModel($pirep)->departureIcao)->toBe('');
});

it('sends SimBrief the alternate airport ICAO from the seven form', function (): void {
    useSevenTheme();
    updateSetting('simbrief.api_key', 'test-key');
    $subfleet = Subfleet::factory()->create();
    $aircraft = Aircraft::factory()->create(['subfleet_id' => $subfleet->id, 'airport_id' => $this->airport->id]);
    $flight = Flight::factory()->create([
        'dpt_airport_id' => $this->airport->id,
        'arr_airport_id' => $this->airport->id,
        'alt_airport_id' => $this->airport->id,
    ]);
    $flight->subfleets()->attach($subfleet);
    $user = User::factory()->create(['simbrief_username' => 'pilot', 'curr_airport_id' => $this->airport->id]);

    $this->actingAs($user)
        ->get(route('frontend.simbrief.generate', ['flight_id' => $flight->id, 'aircraft_id' => $aircraft->id]))
        ->assertOk()
        ->assertSee('<input name="altn" type="text" class="form-control" maxlength="8" value="VHHH">', false);
});
