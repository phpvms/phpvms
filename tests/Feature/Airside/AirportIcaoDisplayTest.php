<?php

declare(strict_types=1);

use Illuminate\Testing\TestResponse;

require_once __DIR__.'/Support.php';
require_once __DIR__.'/Flights/Support.php';

use App\Contracts\Metar as MetarProvider;
use App\Enums\PirepState;
use App\Features\Dashboard\Livewire\NextFlight;
use App\Features\Shell\ShellData;
use App\Http\Data\ActiveSectorData;
use App\Http\Data\PirepListItemData;
use App\Http\Data\TourLegData;
use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\Flight;
use App\Models\Pirep;
use App\Models\SimBrief;
use App\Models\Subfleet;
use App\Models\User;
use App\Notifications\Messages\Broadcast\PirepFiled;
use App\Notifications\Notifiables\PublicBroadcast;
use App\Services\GeoService;
use App\Widgets\LatestPireps;
use Igaster\LaravelTheme\Facades\Theme;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

// Page text without inline scripts: map GeoJSON carries ids that are not displayed.
function visibleText(TestResponse $response): string
{
    return strip_tags((string) preg_replace('#<script\b.*?</script>#si', '', (string) $response->getContent()));
}

// An airport added from the catalog keeps the catalog's id, which is not its ICAO.
beforeEach(function (): void {
    airsideFlightsBaseline();
    $this->withoutVite();

    $this->airport = Airport::factory()->create(['id' => 'okXYmcTgaLmK', 'icao' => 'VHHH']);
    $this->other = Airport::factory()->create(['id' => 'KJFK', 'icao' => 'KJFK']);
    $this->pilot = User::factory()->create([
        'home_airport_id' => $this->airport->id,
        'curr_airport_id' => $this->airport->id,
    ]);
    $this->pirep = Pirep::factory()->create([
        'user_id'        => $this->pilot->id,
        'dpt_airport_id' => $this->airport->id,
        'arr_airport_id' => $this->other->id,
    ]);
    $this->flight = Flight::factory()->create([
        'dpt_airport_id' => $this->airport->id,
        'arr_airport_id' => $this->other->id,
        'alt_airport_id' => null,
    ]);
});

it('carries the airport ICAO in the frontend data objects', function (): void {
    $pirep = $this->pirep->load(['airline', 'aircraft', 'dpt_airport', 'arr_airport']);

    expect(PirepListItemData::fromModel($pirep))
        ->dpt->toBe('VHHH')
        ->arr->toBe('KJFK')
        ->and(ActiveSectorData::fromModel($pirep->fill(['state' => PirepState::IN_PROGRESS])))
        ->departureIcao->toBe('VHHH')
        ->and(TourLegData::fromModel($this->flight, []))
        ->dpt->toBe('VHHH');
});

it('shows the airport ICAO for the last flight in the dashboard and header', function (): void {
    $this->pilot->update(['last_pirep_id' => $this->pirep->id]);

    Livewire::actingAs($this->pilot->fresh())->test(NextFlight::class)
        ->assertSet('lastFlight.route', 'VHHH → KJFK');

    $request = Request::create('/dashboard');
    $request->setUserResolver(fn (): User => $this->pilot->fresh());

    expect(app(ShellData::class, ['request' => $request])->previousFlight()['route'])->toBe('VHHH → KJFK');
});

it('shows the airport ICAO on the airside roster, airport page and latest pireps widget', function (): void {
    useAirside();
    $this->actingAs($this->pilot);

    $this->get(route('frontend.users.index'))
        ->assertOk()
        ->assertDontSeeText('okXYmcTgaLmK');

    $this->get(route('frontend.airports.show', ['id' => $this->other->id]))
        ->assertOk()
        ->assertSeeText('VHHH')
        ->assertDontSeeText('okXYmcTgaLmK');

    $this->pirep->update(['state' => PirepState::ACCEPTED, 'submitted_at' => now()]);

    expect(strip_tags(new LatestPireps(['count' => 5])->run()->render()))
        ->toContain('VHHH')
        ->not->toContain('okXYmcTgaLmK');
});

it('shows the airport ICAO in the seven theme', function (): void {
    // Records the stations the weather widgets ask for, and keeps the test off the network.
    $metar = new class() extends MetarProvider
    {
        public array $requested = [];

        public function metar(string $icao): string
        {
            $this->requested[] = $icao;

            return '';
        }

        public function taf(string $icao): string
        {
            return '';
        }

        protected function get_metar($icao): string
        {
            return '';
        }

        protected function get_taf($icao): string
        {
            return '';
        }
    };
    app()->instance(MetarProvider::class, $metar);

    updateSetting('general.theme', 'seven');
    Theme::set('seven');
    $this->actingAs($this->pilot);

    foreach ([
        route('frontend.flights.show', ['flight' => $this->flight->id]),
        route('frontend.pireps.show', ['id' => $this->pirep->id]),
        route('frontend.users.index'),
    ] as $url) {
        expect(visibleText($this->get($url)->assertOk()))->not->toContain('okXYmcTgaLmK');
    }

    expect(visibleText($this->get(route('frontend.flights.show', ['flight' => $this->flight->id]))))->toContain('VHHH')
        ->and($metar->requested)->toContain('VHHH')->not->toContain('okXYmcTgaLmK');
});

it('shows the airport ICAO on the airside flight page and asks for its weather by it', function (): void {
    $metar = new class() extends MetarProvider
    {
        public array $requested = [];

        public function metar(string $icao): string
        {
            $this->requested[] = $icao;

            return '';
        }

        public function taf(string $icao): string
        {
            return '';
        }

        protected function get_metar($icao): string
        {
            return '';
        }

        protected function get_taf($icao): string
        {
            return '';
        }
    };
    app()->instance(MetarProvider::class, $metar);
    useAirside();
    Livewire::withoutLazyLoading();
    $this->flight->update(['dpt_airport_id' => $this->other->id, 'arr_airport_id' => $this->airport->id]);

    $page = visibleText($this->actingAs($this->pilot)->get(route('frontend.flights.show', ['flight' => $this->flight->id]))->assertOk());

    expect($page)->toContain('VHHH')->not->toContain('okXYmcTgaLmK')
        ->and($metar->requested)->toContain('VHHH')->not->toContain('okXYmcTgaLmK');

    // The flight has no alternate of its own, so the top fact shows the OFP's.
    Storage::put('simbrief/alternate.json', readDataFile('simbrief/briefing.json'));
    SimBrief::factory()->create([
        'user_id'       => $this->pilot->id,
        'flight_id'     => $this->flight->id,
        'pirep_id'      => null,
        'ofp_json_path' => 'simbrief/alternate.json',
    ]);

    expect(visibleText($this->get(route('frontend.flights.show', ['flight' => $this->flight->id]))))
        ->toMatch('/Alternate\s+OMAA/');
});

it('sends the airport ICAO to API clients, maps and Discord', function (): void {
    apiAs($this->pilot);
    $this->getJson('/api/user')
        ->assertOk()
        ->assertJsonPath('data.home_airport', 'VHHH')
        ->assertJsonPath('data.curr_airport', 'VHHH');

    $subfleet = Subfleet::factory()->create(['hub_id' => $this->airport->id]);
    $aircraft = Aircraft::factory()->create([
        'subfleet_id' => $subfleet->id,
        'airport_id'  => $this->airport->id,
        'hub_id'      => $this->airport->id,
    ]);

    $this->getJson('/api/fleet/aircraft/'.$aircraft->id)
        ->assertOk()
        ->assertJsonPath('data.airport_id', 'VHHH')
        ->assertJsonPath('data.hub_id', 'VHHH')
        ->assertJsonPath('data.subfleet.hub_id', 'VHHH');

    expect(json_decode((string) json_encode(app(GeoService::class)->flightGeoJson($this->flight)), true)['route_points']['features'][0]['properties']['name'])->toBe('VHHH')
        ->and(json_encode(new PirepFiled($this->pirep)->toDiscord(app(PublicBroadcast::class))->toArray()))
        ->toContain('VHHH')->not->toContain('okXYmcTgaLmK');

    // A soft-deleted airport keeps its code.
    $this->airport->delete();

    expect($this->flight->fresh()->dpt_icao)->toBe('VHHH')
        ->and($this->pirep->fresh()->dpt_icao)->toBe('VHHH');
});

it('shows the airport ICAO on the airside dashboard and lists a PIREP whose aircraft was deleted', function (): void {
    useAirside();
    $this->actingAs($this->pilot);

    expect(visibleText($this->get(route('frontend.dashboard.index'))->assertOk()))
        ->toMatch('/At\s+VHHH/');

    $this->pirep->aircraft->delete();
    apiAs($this->pilot);
    $this->getJson('/api/user/pireps')->assertOk()->assertJsonCount(1, 'data');
});
