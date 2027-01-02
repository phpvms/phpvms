<?php

declare(strict_types=1);

use App\Models\Aircraft;
use App\Models\FleetGroup;
use App\Models\Flight;
use App\Models\FlightBundle;
use App\Models\Subfleet;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * The suite starts on the migrated schema, so a test that needs the old tables
 * calls down() first.
 */

beforeEach(function (): void {
    $this->migration = require database_path('migrations/2027_01_02_100000_create_fleet_assignments.php');
});

/**
 * The rows of a table as sorted strings, to compare them as a set.
 *
 * @param list<string> $columns
 */
function fleetRows(string $table, array $columns, ?string $notNull = null): Collection
{
    return DB::table($table)
        ->when($notNull, fn ($query) => $query->whereNotNull($notNull))
        ->get($columns)
        ->map(fn (object $row): string => implode('|', (array) $row))
        ->sort()
        ->values();
}

it('moves both old tables across and drops them', function (): void {
    $this->migration->down();

    [$first, $second] = Flight::factory()->count(2)->create();
    [$a, $b] = Subfleet::factory()->count(2)->create();
    $bundle = FlightBundle::factory()->create();

    DB::table('flight_subfleet')->insert([
        ['flight_id' => $first->id, 'subfleet_id' => $a->id],
        ['flight_id' => $first->id, 'subfleet_id' => $b->id],
        ['flight_id' => $second->id, 'subfleet_id' => $b->id],
    ]);
    DB::table('bundle_subfleet')->insert([
        ['bundle_id' => $bundle->id, 'subfleet_id' => $a->id],
        ['bundle_id' => $bundle->id, 'subfleet_id' => $b->id],
    ]);

    $pins = fleetRows('flight_subfleet', ['flight_id', 'subfleet_id']);
    $defaults = fleetRows('bundle_subfleet', ['bundle_id', 'subfleet_id']);

    $this->migration->up();

    expect(fleetRows('fleet_assignments', ['flight_id', 'subfleet_id'], 'flight_id')->all())->toBe($pins->all())
        ->and(fleetRows('fleet_assignments', ['bundle_id', 'subfleet_id'], 'bundle_id')->all())->toBe($defaults->all())
        ->and(DB::table('fleet_assignments')->count())->toBe(5)
        ->and(Schema::hasTable('flight_subfleet'))->toBeFalse()
        ->and(Schema::hasTable('bundle_subfleet'))->toBeFalse();
});

it('collapses duplicate flight_subfleet rows', function (): void {
    $this->migration->down();

    $flight = Flight::factory()->create();
    $subfleet = Subfleet::factory()->create();
    $row = ['flight_id' => $flight->id, 'subfleet_id' => $subfleet->id];
    DB::table('flight_subfleet')->insert([$row, $row]);

    $this->migration->up();

    expect(DB::table('fleet_assignments')->where($row)->count())->toBe(1);
});

it('keeps rows that point at a soft-deleted subfleet', function (): void {
    $this->migration->down();

    $flight = Flight::factory()->create();
    $bundle = FlightBundle::factory()->create();
    $subfleet = Subfleet::factory()->create();
    DB::table('flight_subfleet')->insert(['flight_id' => $flight->id, 'subfleet_id' => $subfleet->id]);
    DB::table('bundle_subfleet')->insert(['bundle_id' => $bundle->id, 'subfleet_id' => $subfleet->id]);
    $subfleet->delete();

    $this->migration->up();

    expect(DB::table('fleet_assignments')->where('subfleet_id', $subfleet->id)->count())->toBe(2);
});

it('starts over after a run that died before dropping the old tables', function (): void {
    $this->migration->down();

    $flight = Flight::factory()->create();
    $subfleet = Subfleet::factory()->create();
    DB::table('flight_subfleet')->insert(['flight_id' => $flight->id, 'subfleet_id' => $subfleet->id]);

    Schema::create('fleet_groups', fn ($table) => $table->id());
    Schema::create('fleet_assignments', fn ($table) => $table->id());

    $this->migration->up();

    expect(fleetRows('fleet_assignments', ['flight_id', 'subfleet_id'])->all())->toBe([$flight->id.'|'.$subfleet->id])
        ->and(Schema::hasTable('flight_subfleet'))->toBeFalse();
});

it('restores direct subfleet rows on rollback and drops aircraft and group rows', function (): void {
    $flight = Flight::factory()->create();
    $bundle = FlightBundle::factory()->create();
    $subfleet = Subfleet::factory()->create();
    $aircraft = Aircraft::factory()->create(['subfleet_id' => $subfleet->id]);
    $group = FleetGroup::factory()->create();

    foreach ([$flight, $bundle] as $owner) {
        $owner->subfleets()->attach($subfleet);
        $owner->assignedAircraft()->attach($aircraft);
        $owner->fleetGroups()->attach($group);
    }
    $group->subfleets()->attach($subfleet);

    $this->migration->down();

    expect(fleetRows('flight_subfleet', ['flight_id', 'subfleet_id'])->all())->toBe([$flight->id.'|'.$subfleet->id])
        ->and(fleetRows('bundle_subfleet', ['bundle_id', 'subfleet_id'])->all())->toBe([$bundle->id.'|'.$subfleet->id])
        ->and(Schema::hasTable('fleet_assignments'))->toBeFalse()
        ->and(Schema::hasTable('fleet_groups'))->toBeFalse();
});

it('recreates the old tables with their keys and indexes on rollback', function (): void {
    $this->migration->down();

    $keys = fn (string $table): array => collect(Schema::getForeignKeys($table))
        ->mapWithKeys(fn (array $key): array => [$key['columns'][0] => $key['foreign_table'].':'.$key['on_delete']])
        ->sortKeys()
        ->all();
    $hasIndex = fn (string $table, array $columns): bool => Schema::hasIndex($table, $columns);

    expect($keys('flight_subfleet'))->toBe(['flight_id' => 'flights:cascade', 'subfleet_id' => 'subfleets:cascade'])
        ->and($keys('bundle_subfleet'))->toBe(['bundle_id' => 'flight_bundles:cascade', 'subfleet_id' => 'subfleets:cascade'])
        ->and($hasIndex('flight_subfleet', ['flight_id', 'subfleet_id']))->toBeTrue()
        ->and($hasIndex('flight_subfleet', ['subfleet_id', 'flight_id']))->toBeTrue()
        ->and($hasIndex('bundle_subfleet', ['subfleet_id', 'bundle_id']))->toBeTrue()
        ->and(Schema::hasIndex('bundle_subfleet', ['bundle_id', 'subfleet_id'], 'primary'))->toBeTrue();
});

it('indexes every allowed pair and every target', function (): void {
    foreach (['flight_id', 'bundle_id', 'owner_group_id'] as $owner) {
        foreach (['subfleet_id', 'aircraft_id', 'group_id'] as $target) {
            expect(Schema::hasIndex('fleet_assignments', [$owner, $target], 'unique'))
                ->toBe([$owner, $target] !== ['owner_group_id', 'group_id'], $owner.' + '.$target);
        }
    }

    foreach (['subfleet_id', 'aircraft_id', 'group_id'] as $target) {
        expect(Schema::hasIndex('fleet_assignments', [$target]))->toBeTrue();
    }
});

it('has the database refuse a malformed row', function (Closure $row): void {
    DB::table('fleet_assignments')->insert($row());
})->with([
    'no owner'   => [fn (): array => ['subfleet_id' => Subfleet::factory()->create()->id]],
    'two owners' => [fn (): array => [
        'flight_id'   => Flight::factory()->create()->id,
        'bundle_id'   => FlightBundle::factory()->create()->id,
        'subfleet_id' => Subfleet::factory()->create()->id,
    ]],
    'no target'   => [fn (): array => ['flight_id' => Flight::factory()->create()->id]],
    'two targets' => [fn (): array => [
        'flight_id'   => Flight::factory()->create()->id,
        'subfleet_id' => Subfleet::factory()->create()->id,
        'aircraft_id' => Aircraft::factory()->create()->id,
    ]],
    'a group inside a group' => [fn (): array => [
        'owner_group_id' => FleetGroup::factory()->create()->id,
        'group_id'       => FleetGroup::factory()->create()->id,
    ]],
])->throws(QueryException::class)
    ->skip(fn (): bool => DB::connection()->getDriverName() === 'sqlite', 'SQLite cannot add a CHECK to a table; the model enforces the rule.');
