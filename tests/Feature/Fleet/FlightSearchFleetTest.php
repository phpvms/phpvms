<?php

declare(strict_types=1);

use App\Enums\AircraftStatus;
use App\Features\Fleet\Data\FleetAcceptance;
use App\Features\Fleet\Queries\FleetResolver;
use App\Features\Fleet\Queries\FlightsAccepting;
use App\Models\Aircraft;
use App\Models\FleetGroup;
use App\Models\Flight;
use App\Models\FlightBundle;
use App\Models\Rank;
use App\Models\Subfleet;
use App\Models\Typerating;
use App\Models\User;
use App\Services\FlightService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    updateSetting('operations.restrict_aircraft_to_rank', false);
    updateSetting('operations.restrict_aircraft_to_typerating', false);
    updateSetting('operations.only_flights_from_current', false);
    updateSetting('pilots.restrict_to_company', false);

    // Two types in one subfleet, and another subfleet nobody searches for.
    $this->subfleet = Subfleet::factory()->create();
    $this->aircraft = Aircraft::factory()->create(['subfleet_id' => $this->subfleet->id, 'icao' => 'B738']);
    $this->sibling = Aircraft::factory()->create(['subfleet_id' => $this->subfleet->id, 'icao' => 'B38M']);
    $this->other = Subfleet::factory()->create();
    Aircraft::factory()->create(['subfleet_id' => $this->other->id, 'icao' => 'A320']);

    Typerating::create(['name' => 'B737', 'type' => 'B737'])->subfleets()->attach($this->subfleet);
});

/** A flight in a bundle of its own, because the factory shares one. */
function searchableFlight(array $attributes = []): Flight
{
    return Flight::factory()->create(['bundle_id' => FlightBundle::factory(), ...$attributes]);
}

function putOnList(Flight|FlightBundle $owner, Subfleet|Aircraft $target, bool $inGroup = false): void
{
    if ($inGroup) {
        $group = FleetGroup::factory()->create();
        $owner->fleetGroups()->attach($group);
        $relation = $target instanceof Subfleet ? $group->subfleets() : $group->aircraft();
    } else {
        $relation = $target instanceof Subfleet ? $owner->subfleets() : $owner->assignedAircraft();
    }

    $relation->attach($target);
}

/** @return list<string> */
function foundIds(Builder $flights): array
{
    return $flights->pluck('id')->sort()->values()->all();
}

/** @return list<string> */
function sortedIds(Flight ...$flights): array
{
    return collect($flights)->pluck('id')->sort()->values()->all();
}

dataset('places on a list', [
    'subfleet of the flight'            => [false, 'subfleet', false],
    'aircraft of the flight'            => [false, 'aircraft', false],
    'subfleet in a group'               => [false, 'subfleet', true],
    'aircraft in a group'               => [false, 'aircraft', true],
    'subfleet of the bundle'            => [true, 'subfleet', false],
    'aircraft of the bundle'            => [true, 'aircraft', false],
    'subfleet in a group of the bundle' => [true, 'subfleet', true],
    'aircraft in a group of the bundle' => [true, 'aircraft', true],
]);

dataset('filters', [
    'subfleet'    => [fn (Subfleet $subfleet): Builder => Flight::query()->withSubfleet($subfleet->id)],
    'type rating' => [fn (Subfleet $subfleet): Builder => Flight::query()->forTypeRating($subfleet->typeratings()->sole()->id)],
    'icao type'   => [fn (Subfleet $subfleet): Builder => Flight::query()->withIcaoType(' b738 ')],
]);

it('finds a flight by what its list accepts', function (bool $ofBundle, string $kind, bool $inGroup, Closure $find): void {
    $flight = searchableFlight();
    putOnList($ofBundle ? $flight->bundle : $flight, $this->{$kind}, $inGroup);

    $unrelated = searchableFlight();
    putOnList($ofBundle ? $unrelated->bundle : $unrelated, $this->other, $inGroup);

    expect(foundIds($find($this->subfleet)))->toBe([$flight->id]);
})->with('places on a list')->with('filters');

it('ignores the bundle when the flight has its own live list', function (Closure $find): void {
    $flight = searchableFlight();
    putOnList($flight, $this->other);
    putOnList($flight->bundle, $this->subfleet);

    expect(foundIds($find($this->subfleet)))->toBe([]);
})->with('filters');

it('does not match an icao type of a sibling of the assigned aircraft', function (bool $inGroup): void {
    $flight = searchableFlight();
    putOnList($flight, $this->aircraft, $inGroup);

    expect(foundIds(Flight::query()->withIcaoType('B38M')))->toBe([])
        ->and(foundIds(Flight::query()->withIcaoType('B738')))->toBe([$flight->id]);
})->with(['direct' => false, 'in a group' => true]);

it('matches whatever the status of the aircraft', function (): void {
    $this->aircraft->update(['status' => AircraftStatus::MAINTENANCE]);
    [$whole, $single] = [searchableFlight(), searchableFlight()];
    putOnList($whole, $this->subfleet);
    putOnList($single, $this->aircraft);

    expect(foundIds(Flight::query()->withIcaoType('B738')))->toBe(sortedIds($whole, $single));
});

it('matches whatever the state of the bundle', function (): void {
    $flight = searchableFlight();
    putOnList($flight->bundle, $this->subfleet);
    DB::table('flight_bundles')->where('id', $flight->bundle_id)->update(['enabled' => false, 'deleted_at' => now()]);

    expect(foundIds(Flight::query()->withSubfleet($this->subfleet->id)))->toBe([$flight->id]);
});

it('excludes fallback flights from the filters', function (Closure $find): void {
    searchableFlight();
    $listed = searchableFlight();
    putOnList($listed, $this->subfleet, inGroup: true);

    expect(foundIds($find($this->subfleet)))->toBe([$listed->id]);
})->with('filters');

it('searches the api by a subfleet the bundle offers', function (): void {
    $flight = searchableFlight();
    putOnList($flight->bundle, $this->subfleet, inGroup: true);
    searchableFlight();

    apiAs(User::factory()->create());

    $this->get('/api/flights/search?subfleet_id='.$this->subfleet->id)
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $flight->id)
        ->assertJsonPath('data.0.subfleets.0.id', $this->subfleet->id);
});

it('keeps fallback flights without a user in getAccessibleFlightIds', function (): void {
    updateSetting('operations.restrict_aircraft_to_rank', true);
    $pilot = User::factory()->create(['rank_id' => Rank::factory()->create()->id]);

    $open = searchableFlight();
    searchableFlight(['user_id' => $pilot->id]);

    expect(app(FlightService::class)->getAccessibleFlightIds($pilot))
        ->toBe([$open->id]);
});

it('hides a flight whose bundle list the pilot cannot fly', function (bool $inGroup, string $kind): void {
    updateSetting('operations.restrict_aircraft_to_rank', true);
    $rank = Rank::factory()->create();
    $rank->subfleets()->attach($this->subfleet);

    $hidden = searchableFlight();
    putOnList($hidden->bundle, $this->other, $inGroup);
    $flyable = searchableFlight();
    putOnList($flyable->bundle, $this->{$kind}, $inGroup);

    apiAs(User::factory()->create(['rank_id' => $rank->id]));

    $this->get('/api/flights/search')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $flyable->id);
})->with(['direct' => false, 'in a group' => true])->with(['subfleet', 'aircraft']);

it('agrees with the resolver on every kind of list', function (Closure $flights): void {
    $subfleets = Subfleet::factory()->count(4)->hasAircraft(2)->create();
    [$first, $second, $third, $dead] = $subfleets->all();
    $deadAircraft = $third->aircraft->last();

    // An icao each, so that searching for one asks for exactly one aircraft.
    $tails = $subfleets->flatMap->aircraft->values()
        ->each(fn (Aircraft $aircraft, int $i) => $aircraft->update(['icao' => 'T'.$i]));

    $ownLists = [
        'nothing'       => fn (Flight $flight): null => null,
        'subfleet'      => fn (Flight $flight) => putOnList($flight, $first),
        'aircraft'      => fn (Flight $flight) => putOnList($flight, $second->aircraft->first()),
        'group'         => fn (Flight $flight) => putOnList($flight, $third, inGroup: true),
        'tail in group' => fn (Flight $flight) => putOnList($flight, $first->aircraft->last(), inGroup: true),
        'mixed'         => function (Flight $flight) use ($first, $second, $dead): void {
            putOnList($flight, $first);
            putOnList($flight, $second->aircraft->last(), inGroup: true);
            putOnList($flight, $dead);
        },
        'empty group'           => fn (Flight $flight) => $flight->fleetGroups()->attach(FleetGroup::factory()->create()),
        'dead subfleet'         => fn (Flight $flight) => putOnList($flight, $dead),
        'dead aircraft'         => fn (Flight $flight) => putOnList($flight, $deadAircraft),
        'tail of dead subfleet' => fn (Flight $flight) => putOnList($flight, $dead->aircraft->first()),
        'dead group'            => function (Flight $flight) use ($dead, $deadAircraft): void {
            putOnList($flight, $dead, inGroup: true);
            putOnList($flight, $deadAircraft, inGroup: true);
        },
    ];

    $bundles = collect([
        'empty'    => [],
        'subfleet' => [$second, false],
        'aircraft' => [$third->aircraft->first(), false],
        'group'    => [$first, true],
        'dead'     => [$dead, true],
    ])->map(function (array $entry): FlightBundle {
        $bundle = FlightBundle::factory()->create();

        if ($entry !== []) {
            putOnList($bundle, ...$entry);
        }

        return $bundle;
    });

    $labels = [];
    foreach ($bundles as $bundleLabel => $bundle) {
        foreach ($ownLists as $ownLabel => $fill) {
            $flight = searchableFlight(['bundle_id' => $bundle->id]);
            $fill($flight);
            $labels[$flight->id] = $ownLabel.' / bundle: '.$bundleLabel;
        }
    }

    // Through the query builder, so no observer tidies up the assignments.
    DB::table('subfleets')->where('id', $dead->id)->update(['deleted_at' => now()]);
    DB::table('aircraft')->where('id', $deadAircraft->id)->update(['deleted_at' => now()]);

    $accepted = app(FleetResolver::class)->forFlights($flights()->get());
    $resolved = fn (Closure $matches): array => collect($labels)
        ->filter(fn (string $label, string $id): bool => $matches($accepted[$id]))
        ->sort()->values()->all();
    $searched = fn (Builder $found): array => $found->pluck('id')
        ->map(fn (string $id): string => $labels[$id])
        ->sort()->values()->all();

    foreach ($subfleets as $subfleet) {
        expect($searched($flights()->withSubfleet($subfleet->id)))
            ->toBe($resolved(fn (FleetAcceptance $list): bool => in_array($subfleet->id, $list->shownSubfleetIds(), true)));
    }

    foreach ($tails as $aircraft) {
        $live = $aircraft->isNot($deadAircraft) && $aircraft->subfleet_id !== $dead->id;

        expect($searched($flights()->withIcaoType($aircraft->icao)))
            ->toBe($resolved(fn (FleetAcceptance $list): bool => $live && !$list->isOpen() && $list->accepts($aircraft)));
    }

    expect($searched(app(FlightsAccepting::class)->applyOpen($flights())))
        ->toBe($resolved(fn (FleetAcceptance $list): bool => $list->isOpen()))
        ->not->toBeEmpty();
})->with([
    'as stored' => [fn (): Builder => Flight::query()],
    // The column cannot hold a null, so read every flight as if it had one.
    'without a bundle' => [fn (): Builder => Flight::query()->fromSub(
        DB::table('flights')->select(['id', 'deleted_at'])->selectRaw('nullif(bundle_id, bundle_id) as bundle_id'),
        'flights'
    )],
]);

it('agrees with the resolver when combined with other conditions', function (): void {
    updateSetting('operations.restrict_aircraft_to_rank', true);
    [$wanted, $other, $dead] = Subfleet::factory()->count(3)->hasAircraft(1, ['icao' => 'ZZ99'])->create()->all();
    $rating = Typerating::create(['name' => 'Wanted', 'type' => 'WANT']);
    $rating->subfleets()->attach([$wanted->id, $dead->id]);
    $rank = Rank::factory()->create();
    $rank->subfleets()->attach([$wanted->id, $dead->id]);
    $pilot = User::factory()->create(['rank_id' => $rank->id]);

    $lists = [
        'none'                  => fn (Flight|FlightBundle $owner): null => null,
        'subfleet'              => fn (Flight|FlightBundle $owner) => putOnList($owner, $wanted),
        'aircraft'              => fn (Flight|FlightBundle $owner) => putOnList($owner, $wanted->aircraft->sole()),
        'group with subfleet'   => fn (Flight|FlightBundle $owner) => putOnList($owner, $wanted, inGroup: true),
        'group with aircraft'   => fn (Flight|FlightBundle $owner) => putOnList($owner, $wanted->aircraft->sole(), inGroup: true),
        'empty group'           => fn (Flight|FlightBundle $owner) => $owner->fleetGroups()->attach(FleetGroup::factory()->create()),
        'dead subfleet'         => fn (Flight|FlightBundle $owner) => putOnList($owner, $dead),
        'tail of dead subfleet' => fn (Flight|FlightBundle $owner) => putOnList($owner, $dead->aircraft->sole(), inGroup: true),
        'other subfleet'        => fn (Flight|FlightBundle $owner) => putOnList($owner, $other),
        'other in group'        => fn (Flight|FlightBundle $owner) => putOnList($owner, $other->aircraft->sole(), inGroup: true),
    ];

    $labels = [];
    foreach ($lists as $bundleLabel => $fillBundle) {
        $bundle = FlightBundle::factory()->create();
        $fillBundle($bundle);

        foreach ($lists as $ownLabel => $fillFlight) {
            $flight = searchableFlight(['bundle_id' => $bundle->id]);
            $fillFlight($flight);
            $labels[$flight->id] = $ownLabel.' / bundle: '.$bundleLabel;
        }
    }

    // Through the query builder, so no observer tidies up the assignments.
    DB::table('subfleets')->where('id', $dead->id)->update(['deleted_at' => now()]);

    $accepted = app(FleetResolver::class)->forFlights(Flight::query()->get());
    $accepting = fn (Subfleet $subfleet): array => array_filter($labels, fn (string $id): bool => in_array($subfleet->id, $accepted[$id]->shownSubfleetIds(), true), ARRAY_FILTER_USE_KEY);
    $matches = $accepting($wanted);
    $open = array_filter($labels, fn (string $id): bool => $accepted[$id]->isOpen(), ARRAY_FILTER_USE_KEY);
    $found = fn (iterable $ids): array => collect($ids)->map(fn (string $id): string => $labels[$id])->sort()->values()->all();
    $expected = fn (array $flights): array => collect($flights)->sort()->values()->all();

    expect($matches)->not->toBeEmpty()->and($open)->not->toBeEmpty();

    $filters = [
        [$matches, fn (Builder $flights): Builder => $flights->scopes(['withSubfleet' => $wanted->id])],
        [$matches, fn (Builder $flights): Builder => $flights->scopes(['forTypeRating' => $rating->id])],
        [$matches + $accepting($other), fn (Builder $flights): Builder => $flights->where(fn (Builder $either): Builder => $either
            ->where(fn (Builder $q): Builder => $q->scopes(['withSubfleet' => $wanted->id]))
            ->orWhere(fn (Builder $q): Builder => $q->scopes(['withSubfleet' => $other->id])))],
    ];

    foreach ($filters as [$expectedFlights, $filter]) {
        $unmatched = array_key_first(array_diff_key($labels, $expectedFlights));
        $skipped = array_key_first($expectedFlights);

        expect($found($filter(Flight::query())->pluck('id')))->toBe($expected($expectedFlights))
            ->and($found(Flight::query()->whereNot(fn (Builder $q): Builder => $filter($q))->pluck('id')))
            ->toBe($expected(array_diff_key($labels, $expectedFlights)))
            ->and($found($filter(Flight::query()->where('id', '!=', $skipped))->pluck('id')))
            ->toBe($expected(array_diff_key($expectedFlights, [$skipped => true])))
            ->and($found($filter(Flight::query())->orWhere('id', $unmatched)->pluck('id')))
            ->toBe($expected($expectedFlights + [$unmatched => $labels[$unmatched]]))
            ->and($filter(Flight::query())->paginate(5)->total())->toBe(count($expectedFlights));
    }

    expect($found(app(FlightService::class)->getAccessibleFlightIds($pilot)))->toBe($expected($matches + $open));
});

it('keeps the own list of a deleted flight above its bundle', function (Closure $find): void {
    $flight = searchableFlight();
    putOnList($flight, $this->other);
    putOnList($flight->bundle, $this->subfleet);
    $listed = searchableFlight();
    putOnList($listed, $this->subfleet);
    DB::table('flights')->whereIn('id', [$flight->id, $listed->id])->update(['deleted_at' => now()]);

    expect(foundIds($find($this->subfleet)->withTrashed()))->toBe([$listed->id])
        ->and(foundIds(app(FlightsAccepting::class)->applyOpen(Flight::withTrashed())))->toBe([]);
})->with('filters');
