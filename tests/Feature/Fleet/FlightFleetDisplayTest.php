<?php

declare(strict_types=1);

require_once __DIR__.'/../Airside/Flights/Support.php';

use App\Models\Aircraft;
use App\Models\Bid;
use App\Models\FleetGroup;
use App\Models\Flight;
use App\Models\FlightBundle;
use App\Models\Subfleet;
use App\Models\User;
use App\Support\HttpClient;
use Igaster\LaravelTheme\Facades\Theme;
use Illuminate\Support\Facades\DB;

/*
 * What pilots read about a flight's fleet, in both themes.
 */

beforeEach(function (): void {
    useAirside();
    airsideFlightsBaseline();
    $this->withoutVite();
    // The pages show weather, which would otherwise be fetched.
    $this->mock(HttpClient::class)->shouldReceive('get')->andReturn('');
    updateSetting('operations.only_company_aircraft', false);
    updateSetting('operations.restrict_aircraft_to_rank', false);
    updateSetting('operations.restrict_aircraft_to_typerating', false);

    $this->bundle = FlightBundle::factory()->create(['enabled' => true]);
    $this->pilot = User::factory()->create();
    $this->whole = Subfleet::factory()->create(['type' => 'WHOLE-TYPE', 'name' => 'Whole fleet']);
    $this->partial = Subfleet::factory()->create(['type' => 'PART-TYPE', 'name' => 'Partial fleet']);
    Aircraft::factory()->create(['registration' => 'N-WHOLE', 'subfleet_id' => $this->whole->id]);
    foreach (['N-PART2', 'N-PART1', 'N-OTHER'] as $registration) {
        $this->{$registration} = Aircraft::factory()->create(['registration' => $registration, 'subfleet_id' => $this->partial->id]);
    }

    $this->actingAs($this->pilot);
});

function theme(string $name): void
{
    updateSetting('general.theme', $name);
    Theme::set($name);
}

function displayFlight(FlightBundle $bundle): Flight
{
    return Flight::factory()->create(['bundle_id' => $bundle->id, 'enabled' => true, 'visible' => true]);
}

it('shows registrations on the flight page for a partial subfleet only', function (string $theme): void {
    theme($theme);
    $flight = displayFlight($this->bundle);
    $flight->subfleets()->attach($this->whole);
    $flight->assignedAircraft()->attach([$this->{'N-PART2'}->id, $this->{'N-PART1'}->id]);

    $this->get(route('frontend.flights.show', $flight->id))
        ->assertOk()
        ->assertSee('N-PART1, N-PART2')
        ->assertDontSee('N-WHOLE')
        ->assertDontSee('N-OTHER');
})->with(['seven', 'airside']);

it('names every partial subfleet beside its registrations on the airside page', function (): void {
    $flight = displayFlight($this->bundle);
    $second = Aircraft::factory()->create(['registration' => 'N-SECOND']);
    $flight->assignedAircraft()->attach([$this->{'N-PART1'}->id, $second->id]);

    $this->get(route('frontend.flights.show', $flight->id))
        ->assertOk()
        ->assertSeeInOrder(['Partial fleet', 'N-PART1', $second->subfleet->name.': N-SECOND']);
});

it('shows no registration when a flight has no list', function (string $theme): void {
    theme($theme);

    $this->get(route('frontend.flights.show', displayFlight($this->bundle)->id))
        ->assertOk()
        ->assertDontSee('N-WHOLE')
        ->assertDontSee('N-PART1');
})->with(['seven', 'airside']);

it('never shows a group name to pilots', function (string $theme): void {
    theme($theme);
    $group = FleetGroup::factory()->create(['name' => 'Secret group', 'description' => 'Secret notes']);
    $group->subfleets()->attach($this->whole);
    $group->aircraft()->attach($this->{'N-PART1'});
    $flight = displayFlight($this->bundle);
    $flight->fleetGroups()->attach($group);

    $this->get(route('frontend.flights.show', $flight->id))
        ->assertOk()
        ->assertSee('N-PART1')
        ->assertDontSee('Secret');
    $this->get(route('frontend.flights.index'))->assertOk()->assertSee($flight->ident)->assertDontSee('Secret');
})->with(['seven', 'airside']);

it('lists in the seven flight table what each flight really accepts', function (): void {
    theme('seven');
    $group = FleetGroup::factory()->create();
    $group->subfleets()->attach($this->whole);
    $this->bundle->fleetGroups()->attach($group);
    // The first inherits from the bundle, the second has its own list.
    $inherits = displayFlight($this->bundle);
    $own = displayFlight($this->bundle);
    $own->assignedAircraft()->attach($this->{'N-PART1'});
    $open = displayFlight(FlightBundle::factory()->create());

    $response = $this->get(route('frontend.flights.index'))->assertOk();
    $shown = collect($response->viewData('flights')->items())->keyBy('id')
        ->map(fn (Flight $flight): array => $flight->subfleets->pluck('type')->all());

    expect($shown[$inherits->id])->toBe(['WHOLE-TYPE'])
        ->and($shown[$own->id])->toBe(['PART-TYPE'])
        ->and($shown[$open->id])->toBe([])
        ->and(substr_count($response->getContent(), __('flights.any_subfleet')))->toBe(1);
});

it('lists it on the seven bids page too', function (): void {
    theme('seven');
    $this->bundle->subfleets()->attach($this->whole);
    $flight = displayFlight($this->bundle);
    Bid::create(['user_id' => $this->pilot->id, 'flight_id' => $flight->id]);

    $this->get(route('frontend.flights.bids'))->assertOk()->assertSee('WHOLE-TYPE');
});

it('reads the fleets of a flight page in a constant number of queries', function (): void {
    theme('seven');
    $add = function (): void {
        $group = FleetGroup::factory()->create();
        $group->subfleets()->attach(Subfleet::factory()->create());
        $bundle = FlightBundle::factory()->create();
        $bundle->fleetGroups()->attach($group);
        displayFlight($bundle);
        displayFlight($bundle)->subfleets()->attach(Subfleet::factory()->create());
    };
    $fleetQueries = function (): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get(route('frontend.flights.index'))->assertOk();
        DB::disableQueryLog();

        return collect(DB::getQueryLog())
            ->filter(fn (array $query): bool => str_contains($query['query'], 'fleet_assignments') || str_contains($query['query'], 'subfleets'))
            ->count();
    };

    $add();
    $fleetQueries();
    $few = $fleetQueries();
    $add();
    $add();

    expect($fleetQueries())->toBe($few);
});
