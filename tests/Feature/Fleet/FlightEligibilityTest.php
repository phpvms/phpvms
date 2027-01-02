<?php

declare(strict_types=1);

use App\Enums\AircraftStatus;
use App\Features\Bids\Queries\EligibleAircraft;
use App\Features\Fleet\Enums\FleetSource;
use App\Features\Fleet\Queries\FleetResolver;
use App\Models\Aircraft;
use App\Models\Airline;
use App\Models\Bid;
use App\Models\FleetGroup;
use App\Models\Flight;
use App\Models\FlightBundle;
use App\Models\Rank;
use App\Models\Subfleet;
use App\Models\User;
use App\Services\BidService;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    updateSetting('operations.restrict_aircraft_to_rank', false);
    updateSetting('operations.restrict_aircraft_to_typerating', false);
    updateSetting('operations.only_aircraft_at_dpt_airport', false);
    updateSetting('operations.only_company_aircraft', false);
    updateSetting('operations.block_aircraft', false);

    $this->user = User::factory()->create();

    // The factory shares one bundle between flights, so give this one its own.
    $this->bundle = FlightBundle::factory()->create();
    $this->flight = Flight::factory()->create([
        'airline_id' => $this->user->airline_id,
        'bundle_id'  => $this->bundle->id,
    ]);
});

function subfleetOf(int $aircraft, array $attributes = []): Subfleet
{
    return Subfleet::factory()->hasAircraft($aircraft)->create($attributes);
}

/** @return list<int> */
function acceptedIds(User $user, Flight $flight): array
{
    return Aircraft::query()->allowedFor($user, $flight)->orderBy('aircraft.id')->pluck('aircraft.id')->all();
}

/** @return list<int> */
function aircraftIds(Subfleet ...$subfleets): array
{
    return Aircraft::query()->whereIn('subfleet_id', array_column($subfleets, 'id'))->orderBy('id')->pluck('id')->all();
}

it('accepts only the assigned aircraft, not its siblings', function (): void {
    $aircraft = subfleetOf(3)->aircraft->first();
    $this->flight->assignedAircraft()->attach($aircraft);

    expect(acceptedIds($this->user, $this->flight))->toBe([$aircraft->id])
        ->and($this->flight->accessibleSubfleetsFor($this->user)->modelKeys())->toBe([$aircraft->subfleet_id]);
});

it('adds up a group, a subfleet and an aircraft', function (): void {
    [$grouped, $direct, $partial] = [subfleetOf(2), subfleetOf(2), subfleetOf(2)];
    subfleetOf(2);
    $groupedAircraft = subfleetOf(2)->aircraft->last();
    $single = $partial->aircraft->first();

    $group = FleetGroup::factory()->create();
    $group->subfleets()->attach($grouped);
    $group->aircraft()->attach($groupedAircraft);
    $this->flight->fleetGroups()->attach($group);
    $this->flight->subfleets()->attach($direct);
    $this->flight->assignedAircraft()->attach($single);

    expect(acceptedIds($this->user, $this->flight))
        ->toEqualCanonicalizing([...aircraftIds($grouped, $direct), $single->id, $groupedAircraft->id])
        ->and($this->flight->configuredSubfleets()->modelKeys())
        ->toEqualCanonicalizing([$grouped->id, $direct->id, $partial->id, $groupedAircraft->subfleet_id]);
});

it('follows a group edit without touching the flight', function (): void {
    [$first, $second] = [subfleetOf(1), subfleetOf(1)];
    $group = FleetGroup::factory()->create();
    $group->subfleets()->attach($first);
    $this->flight->fleetGroups()->attach($group);

    expect(acceptedIds($this->user, $this->flight))->toBe(aircraftIds($first));

    $group->subfleets()->attach($second);

    expect(acceptedIds($this->user, $this->flight))->toBe(aircraftIds($first, $second));
});

it('uses the bundle list only when the flight has none', function (): void {
    [$bundled, $own] = [subfleetOf(2), subfleetOf(2)];
    $group = FleetGroup::factory()->create();
    $group->subfleets()->attach($bundled);
    $this->bundle->fleetGroups()->attach($group);

    expect(acceptedIds($this->user, $this->flight))->toBe(aircraftIds($bundled));

    $single = $own->aircraft->first();
    $this->flight->assignedAircraft()->attach($single);

    expect(acceptedIds($this->user, $this->flight))->toBe([$single->id]);
});

it('lists an aircraft once when its subfleet is also listed', function (): void {
    $subfleet = subfleetOf(3);
    $group = FleetGroup::factory()->create();
    $group->aircraft()->attach($subfleet->aircraft->first());
    $this->flight->subfleets()->attach($subfleet);
    $this->flight->assignedAircraft()->attach($subfleet->aircraft->first());
    $this->flight->fleetGroups()->attach($group);

    $acceptance = app(FleetResolver::class)->forFlight($this->flight);
    $shown = $this->flight->accessibleSubfleetsFor($this->user, ['aircraft']);

    expect($acceptance->isPartial($subfleet->id))->toBeFalse()
        ->and($acceptance->aircraft)->toBe([])
        ->and(acceptedIds($this->user, $this->flight))->toBe(aircraftIds($subfleet))
        ->and($shown)->toHaveCount(1)
        ->and($shown->first()->aircraft)->toHaveCount(3);
});

it('stays closed when the only assigned aircraft is in maintenance', function (): void {
    $aircraft = subfleetOf(2)->aircraft->first();
    $aircraft->update(['status' => AircraftStatus::MAINTENANCE]);
    $this->flight->assignedAircraft()->attach($aircraft);

    // The rule below has aircraft to offer, so an open flight would show them.
    $this->bundle->subfleets()->attach(subfleetOf(2));

    expect(new EligibleAircraft()->for($this->flight, $this->user)->count())->toBe(0)
        ->and(acceptedIds($this->user, $this->flight))->toBe([$aircraft->id]);
});

it('falls to the next rule when every entry is soft-deleted', function (): void {
    $bundled = subfleetOf(1);
    $this->bundle->subfleets()->attach($bundled);

    $deletedSubfleet = subfleetOf(1);
    $deletedAircraft = subfleetOf(2)->aircraft->first();
    $ofDeletedSubfleet = subfleetOf(1)->aircraft->first();
    $group = FleetGroup::factory()->create();

    foreach ([$this->flight->subfleets(), $group->subfleets()] as $relation) {
        $relation->attach($deletedSubfleet);
    }
    foreach ([$this->flight->assignedAircraft(), $group->aircraft()] as $relation) {
        $relation->attach([$deletedAircraft->id, $ofDeletedSubfleet->id]);
    }
    $this->flight->fleetGroups()->attach($group);

    // Through the query builder, so no observer tidies up the assignments.
    DB::table('subfleets')->whereIn('id', [$deletedSubfleet->id, $ofDeletedSubfleet->subfleet_id])->update(['deleted_at' => now()]);
    DB::table('aircraft')->where('id', $deletedAircraft->id)->update(['deleted_at' => now()]);

    expect(acceptedIds($this->user, $this->flight))->toBe(aircraftIds($bundled));

    DB::table('aircraft')->where('id', $deletedAircraft->id)->update(['deleted_at' => null]);

    expect(acceptedIds($this->user, $this->flight))->toBe([$deletedAircraft->id]);
});

it('treats an empty group as no entry', function (): void {
    $bundled = subfleetOf(1);
    subfleetOf(1);
    $this->bundle->subfleets()->attach($bundled);
    $this->flight->fleetGroups()->attach(FleetGroup::factory()->create());

    expect(acceptedIds($this->user, $this->flight))->toBe(aircraftIds($bundled));
});

it('keeps an aircraft assigned after it moves to another subfleet', function (): void {
    $aircraft = subfleetOf(2)->aircraft->first();
    $this->flight->assignedAircraft()->attach($aircraft);

    $target = subfleetOf(2);
    $aircraft->update(['subfleet_id' => $target->id]);

    $shown = $this->flight->configuredSubfleets(['aircraft']);

    expect(acceptedIds($this->user, $this->flight))->toBe([$aircraft->id])
        ->and($shown->modelKeys())->toBe([$target->id])
        ->and($shown->first()->aircraft->modelKeys())->toBe([$aircraft->id]);
});

it('applies rank limits to an individually assigned aircraft', function (): void {
    updateSetting('operations.restrict_aircraft_to_rank', true);

    [$flyable, $assigned] = [subfleetOf(1), subfleetOf(1)];
    $rank = Rank::factory()->create();
    $rank->subfleets()->attach($flyable);
    $this->user->update(['rank_id' => $rank->id]);
    $this->bundle->subfleets()->attach($flyable);
    $this->flight->assignedAircraft()->attach($assigned->aircraft->first());

    // Closed, not open to the bundle's aircraft that the pilot could fly.
    expect(acceptedIds($this->user, $this->flight))->toBe([])
        ->and($this->flight->accessibleSubfleetsFor($this->user))->toBeEmpty();

    $rank->subfleets()->attach($assigned);

    expect(acceptedIds($this->user, $this->flight))->toBe(aircraftIds($assigned));
});

it('limits the fallback to the airline when only_company_aircraft is on', function (): void {
    $ours = subfleetOf(2, ['airline_id' => $this->flight->airline_id]);
    $theirs = subfleetOf(2, ['airline_id' => Airline::factory()->create()->id]);
    apiAs($this->user);
    $listed = fn (): array => collect($this->get('/api/flights/'.$this->flight->id.'/aircraft')->assertOk()->json())
        ->pluck('id')->sort()->values()->all();

    expect(acceptedIds($this->user, $this->flight))->toBe(aircraftIds($ours, $theirs))
        ->and($listed())->toBe(aircraftIds($ours, $theirs));

    updateSetting('operations.only_company_aircraft', true);

    expect(acceptedIds($this->user, $this->flight))->toBe(aircraftIds($ours))
        ->and($listed())->toBe(aircraftIds($ours));
});

it('follows bundle defaults on GET /flights/{id}/aircraft', function (): void {
    $bundled = subfleetOf(2);
    subfleetOf(2);
    $this->bundle->subfleets()->attach($bundled);
    apiAs($this->user);

    $rows = $this->get('/api/flights/'.$this->flight->id.'/aircraft')->assertOk()->json();

    expect(array_column($rows, 'id'))->toEqualCanonicalizing(aircraftIds($bundled));
});

it('returns the bid aircraft subfleet for a locked bid when it comes from a group', function (string $owner): void {
    $subfleet = subfleetOf(2);
    $aircraft = $subfleet->aircraft->first();
    $group = FleetGroup::factory()->create();
    $group->subfleets()->attach([$subfleet->id, subfleetOf(1)->id]);
    $this->{$owner}->fleetGroups()->attach($group);
    $bid = Bid::create(['user_id' => $this->user->id, 'flight_id' => $this->flight->id, 'aircraft_id' => $aircraft->id]);
    apiAs($this->user);

    $subfleets = $this->get('/api/user/bids/'.$bid->id)->assertOk()->json('data.flight.subfleets');

    expect($subfleets)->toHaveCount(1)
        ->and($subfleets[0]['id'])->toBe($subfleet->id)
        ->and($subfleets[0]['pivot'])->toBe(['flight_id' => $this->flight->id, 'subfleet_id' => $subfleet->id])
        ->and(array_column($subfleets[0]['aircraft'], 'id'))->toBe([$aircraft->id]);
})->with(['flight', 'bundle']);

it('keeps showing the aircraft of a locked bid after the list drops it', function (string $owner, bool $siblingListed): void {
    $subfleet = subfleetOf(2);
    [$listed, $booked] = $subfleet->aircraft->all();
    $bid = Bid::create(['user_id' => $this->user->id, 'flight_id' => $this->flight->id, 'aircraft_id' => $booked->id]);
    $this->{$owner}->assignedAircraft()->attach($siblingListed ? $listed : subfleetOf(1)->aircraft->first());
    apiAs($this->user);

    $subfleets = $this->get('/api/user/bids/'.$bid->id)->assertOk()->json('data.flight.subfleets');

    expect(acceptedIds($this->user, $this->flight))->not->toContain($booked->id)
        ->and($subfleets)->toHaveCount(1)
        ->and($subfleets[0]['id'])->toBe($subfleet->id)
        ->and($subfleets[0]['pivot'])->toBe(['flight_id' => $this->flight->id, 'subfleet_id' => $subfleet->id])
        ->and(array_column($subfleets[0]['aircraft'], 'id'))->toBe([$booked->id]);
})->with(['flight', 'bundle'])->with(['only a sibling is listed' => true, 'its subfleet left the list' => false]);

it('returns no subfleet for a locked bid on a fallback flight', function (): void {
    $bid = Bid::create([
        'user_id'     => $this->user->id,
        'flight_id'   => $this->flight->id,
        'aircraft_id' => subfleetOf(1)->aircraft->first()->id,
    ]);

    expect(app(BidService::class)->getBid($this->user, $bid->id)->flight->subfleets)->toBeEmpty();
});

it('narrows the loaded aircraft of a partial subfleet', function (Closure $with): void {
    [$partial, $whole] = [subfleetOf(3), subfleetOf(3)];
    $aircraft = $partial->aircraft->first();
    $this->flight->assignedAircraft()->attach($aircraft);
    $this->flight->subfleets()->attach($whole);

    foreach ([$this->flight->configuredSubfleets($with()), $this->flight->accessibleSubfleetsFor($this->user, $with())] as $subfleets) {
        expect($subfleets->find($partial->id)->aircraft->modelKeys())->toBe([$aircraft->id])
            ->and($subfleets->find($whole->id)->aircraft)->toHaveCount(3);
    }
})->with([
    'as a string'    => [fn (): array => ['aircraft', 'fares']],
    'through nested' => [fn (): array => ['aircraft.bid']],
    'with a closure' => [fn (): array => ['aircraft' => fn (Relation $query): Relation => $query->orderBy('id')]],
]);

it('leaves calls without a flight alone', function (): void {
    [$listed, $other] = [subfleetOf(1), subfleetOf(1)];
    $this->flight->subfleets()->attach($listed);

    expect(Aircraft::query()->allowedFor($this->user)->orderBy('id')->pluck('id')->all())->toBe(aircraftIds($listed, $other));
});

it('does not read the lists of other owners for a flight that has no id or bundle', function (): void {
    [$pinned, $bundled, $grouped, $unused] = [subfleetOf(1), subfleetOf(1), subfleetOf(1), subfleetOf(1)];
    $this->flight->subfleets()->attach($pinned);
    $this->bundle->subfleets()->attach($bundled);
    FleetGroup::factory()->create()->subfleets()->attach($grouped);

    $withoutBundle = Flight::factory()->create();
    $withoutBundle->bundle_id = null;

    foreach ([new Flight(), $withoutBundle] as $flight) {
        expect(app(FleetResolver::class)->forFlight($flight)->source)->toBe(FleetSource::Fallback)
            ->and(acceptedIds($this->user, $flight))->toBe(aircraftIds($pinned, $bundled, $grouped, $unused));
    }

    expect(app(FleetResolver::class)->forBundle(new FlightBundle())->source)->toBe(FleetSource::Fallback);

    // An unsaved flight can still name its bundle.
    expect(acceptedIds($this->user, new Flight(['bundle_id' => $this->bundle->id])))->toBe(aircraftIds($bundled));
});

it('keeps a flight with no airline closed when only_company_aircraft is on', function (): void {
    updateSetting('operations.only_company_aircraft', true);
    subfleetOf(1);

    expect(acceptedIds($this->user, new Flight()))->toBe([]);
});

it('refuses a flight loaded without its bundle', function (): void {
    $partial = Flight::query()->select('id')->findOrFail($this->flight->id);

    expect(fn () => Aircraft::query()->allowedFor($this->user, $partial))->toThrow(LogicException::class);
});

it('uses the list of a disabled or deleted bundle', function (): void {
    $bundled = subfleetOf(1);
    subfleetOf(1);
    $this->bundle->subfleets()->attach($bundled);
    DB::table('flight_bundles')->where('id', $this->bundle->id)->update(['enabled' => false, 'deleted_at' => now()]);

    expect(acceptedIds($this->user, $this->flight->fresh()))->toBe(aircraftIds($bundled));
});

it('resolves a bundle on its own', function (): void {
    $aircraft = subfleetOf(2)->aircraft->first();
    $resolver = app(FleetResolver::class);

    expect($resolver->forBundle($this->bundle)->isOpen())->toBeTrue();

    $this->bundle->assignedAircraft()->attach($aircraft);
    $acceptance = $resolver->forBundle($this->bundle);

    expect($acceptance->source)->toBe(FleetSource::Bundle)
        ->and($acceptance->aircraft)->toBe([$aircraft->id => $aircraft->subfleet_id]);
});

it('resolves any number of flights in two queries', function (int $flightCount, int $groupCount): void {
    $groups = FleetGroup::factory()->count($groupCount)->create();
    $groups->each(fn (FleetGroup $group) => $group->subfleets()->attach(subfleetOf(1)));

    // Half pin the groups themselves, half inherit them.
    $inheriting = FlightBundle::factory()->create();
    $inheriting->fleetGroups()->attach($groups);
    $flights = Flight::factory()->count($flightCount)->create(['bundle_id' => $inheriting->id]);
    $flights->nth(2)->each(fn (Flight $flight) => $flight->fleetGroups()->attach($groups));

    // Settings load once per request, whatever is resolved.
    setting('operations.only_company_aircraft');
    DB::enableQueryLog();
    $resolved = app(FleetResolver::class)->forFlights($flights);
    $queries = DB::getQueryLog();
    DB::disableQueryLog();

    expect($queries)->toHaveCount(2)
        ->and($resolved)->toHaveCount($flightCount)
        ->and($resolved[$flights->first()->id]->source)->toBe(FleetSource::Flight);

    foreach ($resolved as $acceptance) {
        expect($acceptance->subfleetIds)->toHaveCount($groupCount);
    }
})->with([
    'one flight, one group' => [1, 1],
    '50 flights, one group' => [50, 1],
    'one flight, 20 groups' => [1, 20],
    '50 flights, 20 groups' => [50, 20],
]);
