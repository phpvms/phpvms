<?php

declare(strict_types=1);

use App\Filament\Resources\FlightBundles\Pages\EditFlightBundle;
use App\Filament\Resources\FlightBundles\RelationManagers\FlightsRelationManager;
use App\Jobs\RecomputeBundleVisibility;
use App\Models\Aircraft;
use App\Models\FleetAssignment;
use App\Models\FleetGroup;
use App\Models\Flight;
use App\Models\FlightBundle;
use App\Models\Subfleet;
use Database\Seeders\RolesPermissionsSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesPermissionsSeeder::class);

    $admin = createAdminUser();

    $this->actingAs($admin);
});

it('bulk-enables selected flights and dispatches visibility recompute', function (): void {
    $bundle = FlightBundle::factory()->create(['enabled' => true]);
    $flights = Flight::factory()->count(3)->create([
        'bundle_id' => $bundle->id,
        'enabled'   => false,
    ]);

    // Fake the queue AFTER factories so observer-dispatched jobs don't count.
    Queue::fake();

    Livewire::test(FlightsRelationManager::class, [
        'ownerRecord' => $bundle,
        'pageClass'   => EditFlightBundle::class,
    ])
        ->selectTableRecords($flights->pluck('id')->all())
        ->callAction(TestAction::make('enable')->table()->bulk())
        ->assertHasNoErrors()
        ->assertNotified();

    $flights->each(function (Flight $flight): void {
        expect($flight->fresh()->enabled)->toBeTrue();
    });

    Queue::assertPushed(
        RecomputeBundleVisibility::class,
        fn (RecomputeBundleVisibility $job): bool => $job->bundleId === $bundle->id,
    );
    Queue::assertPushedTimes(RecomputeBundleVisibility::class, 1);
});

it('bulk-disables selected flights and dispatches visibility recompute', function (): void {
    $bundle = FlightBundle::factory()->create(['enabled' => true]);
    $flights = Flight::factory()->count(2)->create([
        'bundle_id' => $bundle->id,
        'enabled'   => true,
    ]);

    Queue::fake();

    Livewire::test(FlightsRelationManager::class, [
        'ownerRecord' => $bundle,
        'pageClass'   => EditFlightBundle::class,
    ])
        ->selectTableRecords($flights->pluck('id')->all())
        ->callAction(TestAction::make('disable')->table()->bulk())
        ->assertHasNoErrors()
        ->assertNotified();

    $flights->each(function (Flight $flight): void {
        expect($flight->fresh()->enabled)->toBeFalse();
    });

    Queue::assertPushed(
        RecomputeBundleVisibility::class,
        fn (RecomputeBundleVisibility $job): bool => $job->bundleId === $bundle->id,
    );
    Queue::assertPushedTimes(RecomputeBundleVisibility::class, 1);
});

it('bulk-moves selected flights to another bundle and recomputes both bundles', function (): void {
    $source = FlightBundle::factory()->create(['name' => 'Source Bundle']);
    $destination = FlightBundle::factory()->create(['name' => 'Destination Bundle']);

    $flights = Flight::factory()->count(2)->create(['bundle_id' => $source->id]);

    Queue::fake();

    Livewire::test(FlightsRelationManager::class, [
        'ownerRecord' => $source,
        'pageClass'   => EditFlightBundle::class,
    ])
        ->selectTableRecords($flights->pluck('id')->all())
        ->callAction(TestAction::make('move_to_bundle')->table()->bulk(), [
            'bundle_id' => $destination->id,
        ])
        ->assertHasNoErrors()
        ->assertNotified();

    $flights->each(function (Flight $flight) use ($destination): void {
        expect($flight->fresh()->bundle_id)->toBe($destination->id);
    });

    Queue::assertPushed(
        RecomputeBundleVisibility::class,
        fn (RecomputeBundleVisibility $job): bool => $job->bundleId === $source->id,
    );
    Queue::assertPushed(
        RecomputeBundleVisibility::class,
        fn (RecomputeBundleVisibility $job): bool => $job->bundleId === $destination->id,
    );
    Queue::assertPushedTimes(RecomputeBundleVisibility::class, 2);
});

/**
 * @return array{0: FlightBundle, 1: Collection<int, Flight>}
 */
function bundleWithFlights(int $count): array
{
    $bundle = FlightBundle::factory()->create();

    return [$bundle, Flight::factory()->count($count)->create(['bundle_id' => $bundle->id])];
}

/**
 * @param iterable<Flight> $flights
 */
function bulkFlights(FlightBundle $bundle, iterable $flights): Testable
{
    return Livewire::test(FlightsRelationManager::class, [
        'ownerRecord' => $bundle,
        'pageClass'   => EditFlightBundle::class,
    ])->selectTableRecords(collect($flights)->pluck('id')->all());
}

it('bulk assigns, removes and replaces a mix on flights', function (): void {
    [$bundle, $flights] = bundleWithFlights(3);
    [$first, $second] = Subfleet::factory()->count(2)->create();
    $aircraft = Aircraft::factory()->create();
    $group = FleetGroup::factory()->create();
    $selected = $flights->take(2);
    $flights->each(fn (Flight $flight) => $flight->subfleets()->attach($first));

    $list = fn (Flight $flight): array => [
        $flight->fleetGroups()->pluck('fleet_groups.id')->all(),
        $flight->subfleets()->orderBy('subfleets.id')->pluck('subfleets.id')->all(),
        $flight->assignedAircraft()->pluck('aircraft.id')->all(),
    ];

    bulkFlights($bundle, $selected)
        ->callAction(TestAction::make('assign_fleet')->table()->bulk(), [
            'group_ids'    => [$group->id],
            'subfleet_ids' => [$first->id, $second->id],
            'aircraft_ids' => [$aircraft->id],
        ])
        ->assertHasNoErrors()
        ->assertNotified('Fleet added to 2 flights.');
    expect($selected->map($list)->unique()->all())->toBe([[[$group->id], [$first->id, $second->id], [$aircraft->id]]]);

    bulkFlights($bundle, $selected)
        ->callAction(TestAction::make('remove_fleet')->table()->bulk(), [
            'group_ids'    => [$group->id],
            'subfleet_ids' => [$first->id],
        ])
        ->assertHasNoErrors()
        ->assertNotified('Fleet removed from 2 flights.');
    expect($selected->map($list)->unique()->all())->toBe([[[], [$second->id], [$aircraft->id]]]);

    bulkFlights($bundle, $selected)
        ->callAction(TestAction::make('replace_fleet')->table()->bulk(), ['group_ids' => [$group->id]])
        ->assertHasNoErrors()
        ->assertNotified('Fleet replaced on 2 flights.');
    expect($selected->map($list)->unique()->all())->toBe([[[$group->id], [], []]]);

    expect($list($flights->last()))->toBe([[], [$first->id], []])
        ->and(FleetGroup::count())->toBe(1);
});

it('needs something to assign or remove', function (string $action): void {
    [$bundle, $flights] = bundleWithFlights(1);

    bulkFlights($bundle, $flights)
        ->callAction(TestAction::make($action)->table()->bulk(), [])
        ->assertHasActionErrors(['group_ids']);
})->with(['assign_fleet', 'remove_fleet']);

it('warns that replacing with nothing makes flights inherit from their bundle', function (): void {
    [$bundle, $flights] = bundleWithFlights(2);
    $subfleet = Subfleet::factory()->create();
    $flights->each(fn (Flight $flight) => $flight->subfleets()->attach($subfleet));
    $warning = '2 flights will then use the fleet of their bundle';

    bulkFlights($bundle, $flights)
        ->mountAction(TestAction::make('replace_fleet')->table()->bulk())
        ->assertMountedActionModalSee($warning)
        // A group with nothing in it leaves them just as open.
        ->set('mountedActions.0.data.group_ids', [FleetGroup::factory()->create()->id])
        ->assertMountedActionModalSee($warning)
        ->set('mountedActions.0.data.subfleet_ids', [$subfleet->id])
        ->assertMountedActionModalDontSee($warning)
        ->set('mountedActions.0.data', ['group_ids' => [], 'subfleet_ids' => [], 'aircraft_ids' => []])
        ->callMountedAction()
        ->assertHasNoErrors();

    expect(FleetAssignment::query()->whereNotNull('flight_id')->count())->toBe(0);
});

it('counts only the flights that lose a list when replacing with nothing', function (): void {
    [$bundle, $flights] = bundleWithFlights(3);
    $flights[0]->subfleets()->attach(Subfleet::factory()->create());
    // Lists an empty group, so it was open already. The third has no list.
    $flights[1]->fleetGroups()->attach(FleetGroup::factory()->create());

    bulkFlights($bundle, $flights)
        ->mountAction(TestAction::make('replace_fleet')->table()->bulk())
        ->assertMountedActionModalSee('1 flight will then use the fleet of its bundle');

    bulkFlights($bundle, $flights->slice(1))
        ->mountAction(TestAction::make('replace_fleet')->table()->bulk())
        ->assertMountedActionModalDontSee('will then use the fleet');
});

it('counts the flights left without a list once per render', function (string $action): void {
    [$bundle, $flights] = bundleWithFlights(2);
    $subfleet = Subfleet::factory()->create();
    $flights->each(fn (Flight $flight) => $flight->subfleets()->attach($subfleet));
    $page = bulkFlights($bundle, $flights)->mountAction(TestAction::make($action)->table()->bulk());

    DB::flushQueryLog();
    DB::enableQueryLog();
    $page->set('mountedActions.0.data.'.($action === 'remove_fleet' ? 'subfleet_ids' : 'group_ids'), $action === 'remove_fleet' ? [$subfleet->id] : [])
        ->assertMountedActionModalSee('2 flights will then use the fleet');
    DB::disableQueryLog();

    expect(collect(DB::getQueryLog())->filter(fn (array $query): bool => str_contains($query['query'], 'count(distinct'))->count())->toBe(1);
})->with(['remove_fleet', 'replace_fleet']);

it('warns when a bulk removal empties the list of some flights', function (): void {
    [$bundle, $flights] = bundleWithFlights(3);
    [$first, $second] = Subfleet::factory()->count(2)->create();
    $flights[0]->subfleets()->attach($first);
    $flights[1]->subfleets()->attach([$first->id, $second->id]);

    // The third has no list, so nothing changes for it.
    bulkFlights($bundle, $flights)
        ->mountAction(TestAction::make('remove_fleet')->table()->bulk())
        ->assertMountedActionModalDontSee('will then use the fleet')
        ->set('mountedActions.0.data.subfleet_ids', [$first->id])
        ->assertMountedActionModalSee('1 flight will then use the fleet of its bundle')
        ->set('mountedActions.0.data.subfleet_ids', [$first->id, $second->id])
        ->assertMountedActionModalSee('2 flights will then use the fleet of their bundle');
});

it('toggles a flight enabled from the table and dispatches visibility recompute', function (): void {
    $bundle = FlightBundle::factory()->create(['enabled' => true]);
    $flight = Flight::factory()->create([
        'bundle_id' => $bundle->id,
        'enabled'   => false,
    ]);

    // Fake the queue AFTER factories so observer-dispatched jobs don't count.
    Queue::fake();

    Livewire::test(FlightsRelationManager::class, [
        'ownerRecord' => $bundle,
        'pageClass'   => EditFlightBundle::class,
    ])
        ->call('updateTableColumnState', 'enabled', (string) $flight->id, true)
        ->assertHasNoErrors();

    expect($flight->fresh()->enabled)->toBeTrue();

    Queue::assertPushed(
        RecomputeBundleVisibility::class,
        fn (RecomputeBundleVisibility $job): bool => $job->bundleId === $bundle->id,
    );
});
