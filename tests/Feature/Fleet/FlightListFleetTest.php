<?php

declare(strict_types=1);

use App\Features\Fleet\Queries\FleetResolver;
use App\Filament\Resources\Fares\Pages\ListFares;
use App\Models\Aircraft;
use App\Models\Bid;
use App\Models\Fare;
use App\Models\FleetGroup;
use App\Models\Flight;
use App\Models\FlightBundle;
use App\Models\Rank;
use App\Models\Subfleet;
use App\Models\User;
use App\Services\BidService;
use App\Services\FareService;
use Database\Seeders\RolesPermissionsSeeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

/*
 * The fleet of each flight where several are shown at once: the flight list,
 * the pilot's bids and `?with=bid`. FlightEligibilityTest covers one flight.
 */

beforeEach(function (): void {
    updateSetting('operations.restrict_aircraft_to_rank', false);
    updateSetting('operations.restrict_aircraft_to_typerating', false);
    updateSetting('operations.only_aircraft_at_dpt_airport', false);
    updateSetting('operations.only_company_aircraft', false);
    updateSetting('operations.only_flights_from_current', false);
    updateSetting('operations.block_aircraft', false);
    updateSetting('pilots.restrict_to_company', false);

    $this->user = User::factory()->create();

    // The factory shares one bundle between flights, so give these their own.
    $this->bundle = FlightBundle::factory()->create();
    [$this->flight, $this->other] = Flight::factory()->count(2)->create([
        'airline_id' => $this->user->airline_id,
        'bundle_id'  => $this->bundle->id,
    ])->all();
});

function fleetOf(int $aircraft): Subfleet
{
    return Subfleet::factory()->hasAircraft($aircraft)->create();
}

/** @return Collection<string, Flight> keyed by id */
function listedFlights(User $user, Flight ...$flights): Collection
{
    return Flight::query()
        ->whereKey(array_column($flights, 'id'))
        ->withAccessibleSubfleets($user)
        ->get()
        ->keyBy('id');
}

/** @return list<string> */
function queriesOf(Closure $callback): array
{
    // Settings load once per request, whatever is listed.
    setting('operations.only_company_aircraft');

    DB::flushQueryLog();
    DB::enableQueryLog();
    $callback();
    DB::disableQueryLog();

    return array_column(DB::getQueryLog(), 'query');
}

function lockBid(User $user, Flight $flight, Aircraft $aircraft): Bid
{
    return Bid::create(['user_id' => $user->id, 'flight_id' => $flight->id, 'aircraft_id' => $aircraft->id]);
}

/** @return array<string, array<int, list<int>>> flight id => subfleet id => aircraft ids */
function fleetPerFlight(Collection $flights): array
{
    return $flights->mapWithKeys(fn (array $flight): array => [
        $flight['id'] => collect($flight['subfleets'])
            ->mapWithKeys(fn (array $subfleet): array => [$subfleet['id'] => collect($subfleet['aircraft'])->pluck('id')->sort()->values()->all()])
            ->all(),
    ])->all();
}

it('lists subfleets that come from a group', function (string $owner): void {
    [$grouped, $direct] = [fleetOf(2), fleetOf(1)];
    fleetOf(1);
    $group = FleetGroup::factory()->create();
    $group->subfleets()->attach($grouped);
    $this->{$owner}->fleetGroups()->attach($group);
    $this->{$owner}->subfleets()->attach($direct);

    $subfleets = listedFlights($this->user, $this->flight)[$this->flight->id]->subfleets;

    expect($subfleets->modelKeys())->toBe([$grouped->id, $direct->id])
        ->and($subfleets->first()->aircraft)->toHaveCount(2);
})->with(['flight', 'bundle']);

it('narrows a partial subfleet to its assigned aircraft', function (string $owner): void {
    $subfleet = fleetOf(3);
    $assigned = $subfleet->aircraft->get(1);
    $this->{$owner}->assignedAircraft()->attach($assigned);

    $subfleets = listedFlights($this->user, $this->flight)[$this->flight->id]->subfleets;

    expect($subfleets->modelKeys())->toBe([$subfleet->id])
        ->and($subfleets->first()->aircraft->modelKeys())->toBe([$assigned->id]);
})->with(['flight', 'bundle']);

it('does not let one flight narrow another that shares the subfleet', function (): void {
    $subfleet = fleetOf(3);
    $assigned = $subfleet->aircraft->last();
    $this->flight->assignedAircraft()->attach($assigned);
    $this->other->subfleets()->attach($subfleet);

    $flights = listedFlights($this->user, $this->flight, $this->other);
    $partial = $flights[$this->flight->id]->subfleets->first();
    $whole = $flights[$this->other->id]->subfleets->first();

    // Shared instances are what lets SubfleetResource convert each aircraft once.
    expect($partial->aircraft->modelKeys())->toBe([$assigned->id])
        ->and($whole->aircraft)->toHaveCount(3)
        ->and($partial->aircraft->first())->toBe($whole->aircraft->find($assigned->id));

    $whole->aircraft->pop();
    expect($partial->aircraft)->toHaveCount(1);
});

it('keeps the fares of flights that pin the same subfleet apart', function (): void {
    $fare = Fare::factory()->create(['price' => 100]);
    $subfleet = fleetOf(1);
    $subfleet->fares()->attach($fare->id, ['price' => 200]);

    foreach ([[$this->flight, 300], [$this->other, 900]] as [$flight, $price]) {
        $flight->subfleets()->attach($subfleet);
        $flight->fares()->attach($fare->id, ['price' => $price]);
    }

    $flights = listedFlights($this->user, $this->flight, $this->other)
        ->each(fn (Flight $flight): Flight => app(FareService::class)->getReconciledFaresForFlight($flight));

    expect((float) $flights[$this->flight->id]->subfleets->first()->fares->first()->price)->toBe(300.0)
        ->and((float) $flights[$this->other->id]->subfleets->first()->fares->first()->price)->toBe(900.0);
});

it('gives every listed subfleet a flight_id and subfleet_id pivot', function (): void {
    [$whole, $partial, $grouped] = [fleetOf(1), fleetOf(2), fleetOf(1)];
    $group = FleetGroup::factory()->create();
    $group->subfleets()->attach($grouped);

    foreach ([$this->flight, $this->bundle] as $owner) {
        $owner->subfleets()->attach($whole);
        $owner->assignedAircraft()->attach($partial->aircraft->first());
        $owner->fleetGroups()->attach($group);
    }

    foreach (listedFlights($this->user, $this->flight, $this->other) as $flight) {
        expect($flight->subfleets->map(fn (Subfleet $subfleet): array => $subfleet->pivot->toArray())->all())->toBe(
            array_map(
                fn (Subfleet $subfleet): array => ['flight_id' => $flight->id, 'subfleet_id' => $subfleet->id],
                [$whole, $partial, $grouped],
            )
        );
    }
});

it('caps inherited subfleets, including those from a bundle group, lowest ids first', function (): void {
    config(['phpvms.subfleets.inherited_list_limit' => 3]);
    updateSetting('operations.restrict_aircraft_to_rank', true);

    [$closed, $first, $second, $third, $fourth] = [fleetOf(1), fleetOf(1), fleetOf(2), fleetOf(1), fleetOf(1)];
    $rank = Rank::factory()->create();
    $rank->subfleets()->attach([$first->id, $second->id, $third->id, $fourth->id]);
    $this->user->update(['rank_id' => $rank->id]);

    // Highest ids first, so neither insertion order nor the kind of entry can
    // pass for id order. The closed one must not take up a place.
    $group = FleetGroup::factory()->create();
    $group->subfleets()->attach([$fourth->id]);
    $group->subfleets()->attach([$first->id]);
    $this->bundle->subfleets()->attach([$third->id]);
    $this->bundle->subfleets()->attach([$closed->id]);
    $this->bundle->assignedAircraft()->attach($second->aircraft->first());
    $this->bundle->fleetGroups()->attach($group);

    expect(listedFlights($this->user, $this->flight)[$this->flight->id]->subfleets->modelKeys())
        ->toBe([$first->id, $second->id, $third->id]);
});

it("does not cap a flight's own group", function (): void {
    config(['phpvms.subfleets.inherited_list_limit' => 2]);
    $group = FleetGroup::factory()->create();
    $group->subfleets()->attach(collect(range(1, 4))->map(fn (): int => fleetOf(1)->id));
    $this->flight->fleetGroups()->attach($group);

    expect(listedFlights($this->user, $this->flight)[$this->flight->id]->subfleets)->toHaveCount(4);
});

it('shows nothing for a fallback flight', function (): void {
    fleetOf(1);

    $flight = listedFlights($this->user, $this->flight)[$this->flight->id];

    expect($flight->relationLoaded('subfleets'))->toBeTrue()
        ->and($flight->subfleets)->toBeEmpty();
});

it("shows nothing when the pilot may fly none of a partial list, not the bundle's", function (): void {
    updateSetting('operations.restrict_aircraft_to_rank', true);
    [$flyable, $assigned] = [fleetOf(1), fleetOf(1)];
    $rank = Rank::factory()->create();
    $rank->subfleets()->attach($flyable);
    $this->user->update(['rank_id' => $rank->id]);
    $this->bundle->subfleets()->attach($flyable);
    $this->flight->assignedAircraft()->attach($assigned->aircraft->first());

    expect(listedFlights($this->user, $this->flight)[$this->flight->id]->subfleets)->toBeEmpty();
});

it('leaves rows that are not whole flights alone', function (): void {
    $this->flight->subfleets()->attach(fleetOf(1));
    $query = Flight::query()->whereKey([$this->flight->id, $this->other->id])->withAccessibleSubfleets($this->user);

    expect($query->clone()->pluck('id')->all())->toEqualCanonicalizing([$this->flight->id, $this->other->id]);

    foreach ($query->clone()->get(['id']) as $flight) {
        expect($flight->subfleets)->toBeEmpty();
    }
});

it('costs the same queries for 1 and 50 flights, and for groups of 1 and 100 subfleets', function (): void {
    $page = function (int $flightCount, int $subfleetCount): array {
        $group = FleetGroup::factory()->create();
        $group->subfleets()->attach(collect(range(1, $subfleetCount))->map(fn (): int => fleetOf(1)->id));
        $flights = Flight::factory()->count($flightCount)->create(['bundle_id' => $this->bundle->id]);
        $flights->each(fn (Flight $flight) => $flight->fleetGroups()->attach($group));

        $listed = null;
        $queries = queriesOf(function () use (&$listed, $flights): void {
            $listed = listedFlights($this->user, ...$flights->all());
        });

        expect($listed)->toHaveCount($flightCount)
            ->and($listed->every(fn (Flight $flight): bool => $flight->subfleets->count() === $subfleetCount))->toBeTrue();

        return $queries;
    };

    // Flights, lists, group contents, allowed subfleets, subfleets, aircraft, their bids, fares.
    expect($page(1, 1))->toHaveCount(8)
        ->and($page(50, 1))->toHaveCount(8)
        ->and($page(1, 100))->toHaveCount(8)
        ->and($page(50, 100))->toHaveCount(8);
});

it('resolves lists without groups in one query', function (): void {
    $this->flight->subfleets()->attach(fleetOf(1));
    $this->bundle->assignedAircraft()->attach(fleetOf(1)->aircraft->first());

    expect(queriesOf(fn (): array => app(FleetResolver::class)->forFlights([$this->flight, $this->other])))->toHaveCount(1);
});

it('keeps a locked bid in the bid list after the list drops its aircraft', function (string $owner, bool $siblingListed): void {
    $subfleet = fleetOf(3);
    [$listed, $booked] = $subfleet->aircraft->all();
    lockBid($this->user, $this->flight, $booked);
    $this->{$owner}->assignedAircraft()->attach($siblingListed ? $listed : fleetOf(1)->aircraft->first());
    apiAs($this->user);

    $flight = $this->get('/api/user/bids')->assertOk()->json('data.0.flight');

    expect(fleetPerFlight(collect([$flight])))
        ->toBe([$this->flight->id => [$subfleet->id => $siblingListed ? [$listed->id, $booked->id] : [$booked->id]]])
        ->and($flight['subfleets'][0]['pivot'])->toBe(['flight_id' => $this->flight->id, 'subfleet_id' => $subfleet->id])
        ->and($flight['subfleets'][0]['aircraft'][0])->toHaveKey('bid');
})->with(['flight', 'bundle'])->with(['a sibling is listed' => true, 'its subfleet left the list' => false]);

it('shows only the booked aircraft in the bid list once the pilot may not fly its subfleet', function (): void {
    updateSetting('operations.restrict_aircraft_to_rank', true);
    $this->user->update(['rank_id' => Rank::factory()->create()->id]);
    $subfleet = fleetOf(2);
    $booked = $subfleet->aircraft->first();
    $this->flight->subfleets()->attach($subfleet);
    $bid = lockBid($this->user, $this->flight, $booked);

    // The same answer as for the bid on its own.
    foreach ([app(BidService::class)->findBidsForUser($this->user)->first(), app(BidService::class)->getBid($this->user, $bid->id)] as $found) {
        expect($found->flight->subfleets->sole()->aircraft->modelKeys())->toBe([$booked->id]);
    }
});

it('shows a locked bid whose subfleet is past the cap', function (): void {
    config(['phpvms.subfleets.inherited_list_limit' => 1]);
    [$shown, $capped] = [fleetOf(1), fleetOf(1)];
    $this->bundle->subfleets()->attach([$shown->id, $capped->id]);
    lockBid($this->user, $this->flight, $capped->aircraft->first());

    $bid = app(BidService::class)->findBidsForUser($this->user)->first();

    expect($bid->flight->subfleets->modelKeys())->toBe([$capped->id]);
});

it('shows no subfleet in the bid list for a locked bid on a fallback flight', function (): void {
    lockBid($this->user, $this->flight, fleetOf(1)->aircraft->first());

    expect(app(BidService::class)->findBidsForUser($this->user)->first()->flight->subfleets)->toBeEmpty();
});

it('keeps locked bids on one subfleet apart', function (): void {
    $fare = Fare::factory()->create(['price' => 100]);
    $subfleet = fleetOf(3);
    $subfleet->fares()->attach($fare->id);
    $unrelated = fleetOf(1);

    // Both lists dropped the subfleet, so each bid only has its own aircraft.
    foreach ([[$this->flight, 300], [$this->other, 900]] as $i => [$flight, $price]) {
        $flight->subfleets()->attach($unrelated);
        $flight->fares()->attach($fare->id, ['price' => $price]);
        lockBid($this->user, $flight, $subfleet->aircraft[$i]);
    }

    $bids = app(BidService::class)->findBidsForUser($this->user)->keyBy('flight_id');

    foreach ([[$this->flight, 300.0], [$this->other, 900.0]] as $i => [$flight, $price]) {
        $shown = $bids[$flight->id]->flight->subfleets->sole();

        expect($shown->aircraft->modelKeys())->toBe([$subfleet->aircraft[$i]->id])
            ->and($shown->pivot->flight_id)->toBe($flight->id)
            ->and((float) $shown->fares->first()->price)->toBe($price);
    }
});

it('costs the same queries for 1 and 20 locked bids the list dropped', function (): void {
    $unrelated = fleetOf(1);
    $book = function (int $count) use ($unrelated): User {
        $user = User::factory()->create();
        Flight::factory()->count($count)->create()->each(function (Flight $flight) use ($user, $unrelated): void {
            $flight->subfleets()->attach($unrelated);
            lockBid($user, $flight, fleetOf(1)->aircraft->first());
        });

        return $user;
    };
    [$one, $many] = [$book(1), $book(20)];

    $count = fn (User $user): int => count(queriesOf(function () use ($user): void {
        foreach (app(BidService::class)->findBidsForUser($user) as $bid) {
            expect($bid->flight->subfleets)->toHaveCount(1);
        }
    }));

    expect($count($many))->toBe($count($one));
});

it('lists the accepted aircraft and the booked one with the bid token', function (string $url): void {
    $subfleet = fleetOf(3);
    [$listed, $booked] = $subfleet->aircraft->all();
    $unrelated = fleetOf(1);
    [$whole, $fallback] = Flight::factory()->count(2)->create([
        'airline_id' => $this->user->airline_id,
        'bundle_id'  => FlightBundle::factory(),
    ])->all();

    $this->bundle->assignedAircraft()->attach($listed);
    $this->other->subfleets()->attach($unrelated);
    $whole->subfleets()->attach($subfleet);

    foreach ([$this->flight, $this->other, $whole, $fallback] as $flight) {
        lockBid($this->user, $flight, $booked);
    }

    apiAs($this->user);
    $flights = str_contains($url, '{id}')
        ? collect([$this->flight, $this->other, $whole, $fallback])
            ->map(fn (Flight $flight): array => $this->get(str_replace('{id}', $flight->id, $url))->assertOk()->json('data'))
        : collect($this->get($url)->assertOk()->json('data'));

    $all = $subfleet->aircraft->modelKeys();

    expect(fleetPerFlight($flights))->toEqualCanonicalizing([
        $this->flight->id => [$subfleet->id => [$listed->id, $booked->id]],
        $this->other->id  => [$subfleet->id => [$booked->id]],
        $whole->id        => [$subfleet->id => $all],
        $fallback->id     => [$subfleet->id => $all],
    ]);
})->with(['flight list' => '/api/flights?with=bid', 'single flight' => '/api/flights/{id}?with=bid']);

it('resolves every flight with the bid token in one batch', function (): void {
    $book = function (int $count): User {
        $user = User::factory()->create();
        Flight::factory()->count($count)->create(['airline_id' => $user->airline_id])->each(function (Flight $flight) use ($user): void {
            $aircraft = fleetOf(2)->aircraft->first();
            $flight->assignedAircraft()->attach($aircraft);
            lockBid($user, $flight, $aircraft);
        });

        // One that still has to pick its aircraft.
        $unlocked = Flight::factory()->create(['airline_id' => $user->airline_id]);
        $unlocked->subfleets()->attach(fleetOf(1));
        Bid::create(['user_id' => $user->id, 'flight_id' => $unlocked->id]);

        return $user;
    };

    $listQueries = function (User $user): int {
        apiAs($user);

        return collect(queriesOf(fn () => $this->get('/api/flights?with=bid')->assertOk()))
            ->filter(fn (string $sql): bool => str_contains($sql, 'fleet_assignments'))
            ->count();
    };

    expect($listQueries($book(1)))->toBe(1)
        ->and($listQueries($book(5)))->toBe(1);
});

it('keeps the fares of bid flights that share a subfleet apart', function (): void {
    $fare = Fare::factory()->create(['price' => 100]);
    $subfleet = fleetOf(2);
    $subfleet->fares()->attach($fare->id);

    foreach ([[$this->flight, 300], [$this->other, 900]] as $i => [$flight, $price]) {
        $flight->subfleets()->attach($subfleet);
        $flight->fares()->attach($fare->id, ['price' => $price]);
        lockBid($this->user, $flight, $subfleet->aircraft[$i]);
    }

    apiAs($this->user);
    $prices = collect($this->get('/api/flights?with=bid')->assertOk()->json('data'))
        ->mapWithKeys(fn (array $flight): array => [$flight['id'] => (float) $flight['subfleets'][0]['fares'][0]['price']]);

    // SubfleetResource applies the subfleet's own pivot again, which has no
    // price here, so the flight's price is the one sent.
    expect($prices->all())->toEqualCanonicalizing([$this->flight->id => 300.0, $this->other->id => 900.0])
        ->and($prices[$this->flight->id])->toBe(300.0);
});

it('probes the fares of subfleets that come from a group', function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    $this->actingAs(createAdminUser());

    $subfleet = Subfleet::factory()->create(['name' => 'Probed from a group']);
    $subfleet->fares()->attach(Fare::factory()->create()->id);
    $group = FleetGroup::factory()->create();
    $group->subfleets()->attach($subfleet);
    $this->flight->fleetGroups()->attach($group);

    Livewire::test(ListFares::class)
        ->mountAction('probe')
        ->setActionData(['flight_id' => $this->flight->id])
        ->assertMountedActionModalSee('Probed from a group');
});
