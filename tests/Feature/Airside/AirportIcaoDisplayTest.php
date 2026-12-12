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
use App\Models\Airport;
use App\Models\Flight;
use App\Models\Pirep;
use App\Models\User;
use App\Widgets\LatestPireps;
use Igaster\LaravelTheme\Facades\Theme;
use Illuminate\Http\Request;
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
