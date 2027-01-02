<?php

declare(strict_types=1);

use App\Models\Aircraft;
use App\Models\FleetAssignment;
use App\Models\FleetGroup;
use App\Models\Flight;
use App\Models\FlightBundle;
use App\Models\Subfleet;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/*
 * Flights, bundles and groups share one table, so every relation has to leave
 * the rows of the others alone.
 */

dataset('owners', [
    'flight' => [fn (): Flight => Flight::factory()->create()],
    'bundle' => [fn (): FlightBundle => FlightBundle::factory()->create()],
]);

/**
 * Give an owner one entry of each kind.
 *
 * @return array{Subfleet, Aircraft, FleetGroup}
 */
function assignOneOfEach(Flight|FlightBundle $owner): array
{
    $subfleet = Subfleet::factory()->create();
    $aircraft = Aircraft::factory()->create(['subfleet_id' => $subfleet->id]);
    $group = FleetGroup::factory()->create();

    $owner->subfleets()->attach($subfleet);
    $owner->assignedAircraft()->attach($aircraft);
    $owner->fleetGroups()->attach($group);

    return [$subfleet, $aircraft, $group];
}

it('reads each kind of entry through its own relation', function (Flight|FlightBundle $owner): void {
    [$subfleet, $aircraft, $group] = assignOneOfEach($owner);

    expect($owner->subfleets()->pluck('subfleets.id')->all())->toBe([$subfleet->id])
        ->and($owner->assignedAircraft()->pluck('aircraft.id')->all())->toBe([$aircraft->id])
        ->and($owner->fleetGroups()->pluck('fleet_groups.id')->all())->toBe([$group->id]);
})->with('owners');

it('detaching every subfleet leaves aircraft and group entries', function (Flight|FlightBundle $owner): void {
    assignOneOfEach($owner);

    $owner->subfleets()->detach();

    expect($owner->subfleets()->count())->toBe(0)
        ->and($owner->assignedAircraft()->count())->toBe(1)
        ->and($owner->fleetGroups()->count())->toBe(1);
})->with('owners');

it('syncing subfleets leaves aircraft and group entries', function (Flight|FlightBundle $owner): void {
    assignOneOfEach($owner);
    $other = Subfleet::factory()->create();

    $owner->subfleets()->sync([$other->id]);

    expect($owner->subfleets()->pluck('subfleets.id')->all())->toBe([$other->id])
        ->and($owner->assignedAircraft()->count())->toBe(1)
        ->and($owner->fleetGroups()->count())->toBe(1);
})->with('owners');

it('detaching a target from its flights leaves its bundles and groups', function (): void {
    $flight = Flight::factory()->create();
    $bundle = FlightBundle::factory()->create();
    $group = FleetGroup::factory()->create();
    $subfleet = Subfleet::factory()->create();
    foreach ([$flight, $bundle, $group] as $owner) {
        $owner->subfleets()->attach($subfleet);
    }

    $subfleet->flights()->detach();

    expect($subfleet->flights()->count())->toBe(0)
        ->and($subfleet->bundles()->pluck('flight_bundles.id')->all())->toBe([$bundle->id])
        ->and($subfleet->fleetGroups()->pluck('fleet_groups.id')->all())->toBe([$group->id]);
});

it('keeps what a group contains apart from what uses it', function (): void {
    $group = FleetGroup::factory()->create();
    $subfleet = Subfleet::factory()->create();
    $aircraft = Aircraft::factory()->create(['subfleet_id' => $subfleet->id]);
    $flight = Flight::factory()->create();
    $bundle = FlightBundle::factory()->create();

    $group->subfleets()->attach($subfleet);
    $group->aircraft()->attach($aircraft);

    expect($group->isInUse())->toBeFalse();

    $group->flights()->attach($flight);
    $group->bundles()->attach($bundle);

    expect($group->isInUse())->toBeTrue()
        ->and($group->subfleets()->pluck('subfleets.id')->all())->toBe([$subfleet->id])
        ->and($group->aircraft()->pluck('aircraft.id')->all())->toBe([$aircraft->id])
        ->and($group->flights()->pluck('flights.id')->all())->toBe([$flight->id])
        ->and($group->bundles()->pluck('flight_bundles.id')->all())->toBe([$bundle->id])
        ->and($aircraft->fleetGroups()->pluck('fleet_groups.id')->all())->toBe([$group->id])
        ->and($flight->fleetAssignments()->pluck('group_id')->all())->toBe([$group->id]);
});

it('leaves the rows of other owners alone on a model that is not saved', function (): void {
    assignOneOfEach(Flight::factory()->create());
    assignOneOfEach(FlightBundle::factory()->create());

    foreach ([new Flight(), new FlightBundle()] as $unsaved) {
        expect($unsaved->subfleets()->count())->toBe(0);

        $unsaved->subfleets()->detach();
    }

    expect(DB::table('fleet_assignments')->count())->toBe(6);
});

it('offers a flight with no bundle the fallback, not what other flights use', function (): void {
    [$used] = assignOneOfEach(Flight::factory()->create());
    $unused = Subfleet::factory()->create();

    $flight = Flight::factory()->create();
    $flight->bundle_id = null;

    expect($flight->configuredSubfleets()->modelKeys())->toEqualCanonicalizing([$used->id, $unused->id]);
});

it('refuses to delete a group that a flight or bundle uses', function (Flight|FlightBundle $owner): void {
    $group = FleetGroup::factory()->create();
    $owner->fleetGroups()->attach($group);

    // The savepoint keeps PostgreSQL's transaction usable after the failure.
    expect(fn () => DB::transaction(fn () => $group->delete()))->toThrow(QueryException::class)
        ->and(FleetGroup::find($group->id))->not->toBeNull();
})->with('owners');

it('counts a soft-deleted flight as using its group, because the database does', function (): void {
    $group = FleetGroup::factory()->create();
    $flight = Flight::factory()->create();
    $flight->fleetGroups()->attach($group);
    $flight->delete();

    expect($group->isInUse())->toBeTrue();
});

it('does not count an unsaved group as in use', function (): void {
    // Its group_id is null, like that of every assignment of a subfleet.
    Flight::factory()->create()->subfleets()->attach(Subfleet::factory()->create());

    expect(new FleetGroup()->isInUse())->toBeFalse();
});

it('removes the contents of a deleted group', function (): void {
    $group = FleetGroup::factory()->create();
    $group->subfleets()->attach(Subfleet::factory()->create());

    $group->delete();

    expect(DB::table('fleet_assignments')->count())->toBe(0);
});

it('rejects an assignment with no owner, two owners, two targets, or a group inside a group', function (array $columns): void {
    $ids = [
        'flight_id'      => Flight::factory()->create()->id,
        'bundle_id'      => FlightBundle::factory()->create()->id,
        'owner_group_id' => FleetGroup::factory()->create()->id,
        'subfleet_id'    => Subfleet::factory()->create()->id,
        'aircraft_id'    => Aircraft::factory()->create()->id,
        'group_id'       => FleetGroup::factory()->create()->id,
    ];

    expect(fn () => FleetAssignment::create(array_intersect_key($ids, array_flip($columns))))
        ->toThrow(InvalidArgumentException::class)
        ->and(DB::table('fleet_assignments')->count())->toBe(0);
})->with([
    'no owner'               => [['subfleet_id']],
    'two owners'             => [['flight_id', 'bundle_id', 'subfleet_id']],
    'no target'              => [['flight_id']],
    'two targets'            => [['flight_id', 'subfleet_id', 'aircraft_id']],
    'a group inside a group' => [['owner_group_id', 'group_id']],
]);

it('accepts every allowed pair', function (string $owner, string $target): void {
    $ids = [
        'flight_id'      => fn () => Flight::factory()->create()->id,
        'bundle_id'      => fn () => FlightBundle::factory()->create()->id,
        'owner_group_id' => fn () => FleetGroup::factory()->create()->id,
        'subfleet_id'    => fn () => Subfleet::factory()->create()->id,
        'aircraft_id'    => fn () => Aircraft::factory()->create()->id,
        'group_id'       => fn () => FleetGroup::factory()->create()->id,
    ];

    expect(FleetAssignment::create([$owner => $ids[$owner](), $target => $ids[$target]()])->exists)->toBeTrue();
})->with([
    ['flight_id', 'subfleet_id'], ['flight_id', 'aircraft_id'], ['flight_id', 'group_id'],
    ['bundle_id', 'subfleet_id'], ['bundle_id', 'aircraft_id'], ['bundle_id', 'group_id'],
    ['owner_group_id', 'subfleet_id'], ['owner_group_id', 'aircraft_id'],
]);

it('serialises a direct subfleet pivot as flight_id and subfleet_id only', function (): void {
    $flight = Flight::factory()->create();
    $subfleet = Subfleet::factory()->create();
    $flight->subfleets()->attach($subfleet);

    expect($flight->subfleets()->first()->toArray()['pivot'])
        ->toBe(['flight_id' => $flight->id, 'subfleet_id' => $subfleet->id]);
});
