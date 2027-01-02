<?php

declare(strict_types=1);

require_once __DIR__.'/../Airside/Flights/Support.php';

use App\Features\Fleet\Queries\FleetResolver;
use App\Features\Flights\Queries\FlightDetail;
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
    Aircraft::factory()->create(['subfleet_id' => $second->subfleet_id]);
    $flight->assignedAircraft()->attach([$this->{'N-PART1'}->id, $second->id]);

    $this->get(route('frontend.flights.show', $flight->id))
        ->assertOk()
        ->assertSeeInOrder(['Partial fleet', 'N-PART1', $second->subfleet->name.': N-SECOND']);
});

it('names the subfleets accepted in full beside a partial one on the airside page', function (): void {
    $flight = displayFlight($this->bundle);
    $flight->subfleets()->attach([$this->whole->id, Subfleet::factory()->create(['name' => 'Another fleet'])->id]);
    $flight->assignedAircraft()->attach($this->{'N-PART1'});

    $detail = app(FlightDetail::class)->handle($this->pilot, $flight->id);
    $shown = [$detail['subfleet'], ...$detail['registrations']];

    // Whichever subfleet comes first is the page's main value.
    expect($shown)->toHaveCount(3)
        ->and(implode(' ', $shown))->toContain('Whole fleet')->toContain('Another fleet')->toContain('Partial fleet')->toContain('N-PART1')
        ->and($shown)->not->toContain('');

    $this->get(route('frontend.flights.show', $flight->id))
        ->assertOk()
        ->assertSeeInOrder($shown)
        ->assertDontSee('N-WHOLE');
});

it('names only the first subfleet on the airside page when none is partial', function (): void {
    $flight = displayFlight($this->bundle);
    $flight->subfleets()->attach([$this->whole->id, $this->partial->id]);

    expect(app(FlightDetail::class)->handle($this->pilot, $flight->id)['registrations'])->toBe([]);
});

it('does not name a partial subfleet the pilot may not fly', function (): void {
    updateSetting('operations.restrict_aircraft_to_rank', true);
    $this->pilot->rank->subfleets()->sync([$this->whole->id]);
    $flight = displayFlight($this->bundle);
    $flight->subfleets()->attach($this->whole);
    $flight->assignedAircraft()->attach($this->{'N-PART1'});

    $detail = app(FlightDetail::class)->handle($this->pilot, $flight->id);

    expect($detail['subfleet'])->toBe('Whole fleet')->and($detail['registrations'])->toBe([]);
});

it('shows no registration when every aircraft of a subfleet is listed', function (string $theme): void {
    theme($theme);
    $flight = displayFlight($this->bundle);
    $flight->assignedAircraft()->attach([$this->{'N-PART1'}->id, $this->{'N-PART2'}->id, $this->{'N-OTHER'}->id]);
    // A deleted aircraft does not make the subfleet partial.
    Aircraft::factory()->create(['subfleet_id' => $this->partial->id])->delete();

    $this->get(route('frontend.flights.show', $flight->id))
        ->assertOk()
        ->assertSee($theme === 'seven' ? 'PART-TYPE' : 'Partial fleet')
        ->assertDontSee('N-PART1')
        ->assertDontSee('N-OTHER');
})->with(['seven', 'airside']);

it('finds the partial subfleets in a constant number of queries', function (): void {
    $flight = displayFlight($this->bundle);
    $queries = function (int $count) use ($flight): int {
        foreach (Subfleet::factory()->count($count)->hasAircraft(2)->create() as $subfleet) {
            $flight->assignedAircraft()->attach($subfleet->allAircraft()->firstOrFail());
        }
        $accepted = app(FleetResolver::class)->forFlight($flight);
        DB::flushQueryLog();
        DB::enableQueryLog();
        expect($accepted->partialRegistrations())->toHaveCount($flight->assignedAircraft()->count());
        DB::disableQueryLog();

        return collect(DB::getQueryLog())->reject(fn (array $query): bool => str_contains($query['query'], 'fleet_assignments'))->count();
    };

    expect($queries(1))->toBe(2)->and($queries(4))->toBe(2);
});

it('does not say any subfleet when the pilot may fly none of the list', function (): void {
    theme('seven');
    updateSetting('operations.restrict_aircraft_to_rank', true);
    $flight = displayFlight($this->bundle);
    $flight->subfleets()->attach($this->whole);

    $this->get(route('frontend.flights.show', $flight->id))
        ->assertOk()
        ->assertSee(__('flights.subfleet_none_available'))
        ->assertDontSee(__('flights.any_subfleet'));

    $this->get(route('frontend.flights.show', displayFlight(FlightBundle::factory()->create())->id))
        ->assertOk()
        ->assertSee(__('flights.any_subfleet'))
        ->assertDontSee(__('flights.subfleet_none_available'));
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
