<?php

declare(strict_types=1);

use App\Filament\Resources\Subfleets\Pages\EditSubfleet;
use App\Filament\Resources\Subfleets\Pages\ListSubfleets;
use App\Filament\Resources\Subfleets\RelationManagers\AircraftRelationManager;
use App\Filament\Resources\Subfleets\Resources\Aircraft\Pages\EditAircraft;
use App\Models\Aircraft;
use App\Models\FleetGroup;
use App\Models\Flight;
use App\Models\FlightBundle;
use App\Models\Subfleet;
use Database\Seeders\RolesPermissionsSeeder;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

/** In every warning about flights or bundles, and in none about groups. */
const OPENS = 'the whole fleet';

const ARE_YOU_SURE = 'Are you sure you would like to do this?';

beforeEach(function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    $this->actingAs(createAdminUser());
    Filament::setCurrentPanel('admin');
    Filament::setServingStatus();
});

function aircraftOf(Subfleet $subfleet): Testable
{
    return Livewire::test(AircraftRelationManager::class, ['ownerRecord' => $subfleet, 'pageClass' => EditSubfleet::class]);
}

/**
 * @param Collection<int, Aircraft>|Collection<int, Subfleet> $records
 */
function bulkDelete(Testable $page, Collection $records, string $action = DeleteBulkAction::class): Testable
{
    return $page
        ->selectTableRecords($records->modelKeys())
        ->mountAction(TestAction::make($action)->table()->bulk());
}

/**
 * How many queries the warning takes.
 */
function warningQueries(Closure $render): int
{
    DB::flushQueryLog();
    DB::enableQueryLog();
    $render();
    DB::disableQueryLog();

    return collect(DB::getQueryLog())
        ->filter(fn (array $query): bool => str_contains($query['query'], 'owner_group_id'))
        ->count();
}

it('warns before deleting the only aircraft on a list', function (): void {
    $aircraft = Aircraft::factory()->create();
    Flight::factory()->count(2)->create()->each(fn (Flight $flight) => $flight->assignedAircraft()->attach($aircraft));
    FlightBundle::factory()->create()->assignedAircraft()->attach($aircraft);
    // Nobody can fly a deleted flight.
    $deleted = Flight::factory()->create();
    $deleted->assignedAircraft()->attach($aircraft);
    $deleted->delete();

    $warning = [
        ARE_YOU_SURE,
        '2 flights will then use the fleet of their bundle',
        '1 bundle will have no usable subfleet or aircraft left',
    ];

    aircraftOf($aircraft->subfleet)
        ->mountAction(TestAction::make(DeleteAction::class)->table($aircraft))
        ->assertMountedActionModalSee($warning)
        ->assertMountedActionModalDontSee('fleet group');
    bulkDelete(aircraftOf($aircraft->subfleet), new Collection([$aircraft]))->assertMountedActionModalSee($warning);

    Livewire::test(EditAircraft::class, ['record' => $aircraft->id, 'parentRecord' => $aircraft->subfleet])
        ->mountAction(TestAction::make(DeleteAction::class)->schemaComponent(schema: 'saveBar'))
        ->assertMountedActionModalSee($warning)
        ->callMountedAction();

    expect($aircraft->refresh()->trashed())->toBeTrue();
});

it('warns when a list reaches the aircraft through a group, and names the group', function (): void {
    $aircraft = Aircraft::factory()->create();
    [$hollow, $unused, $kept] = FleetGroup::factory()->count(3)->sequence(['name' => 'Hollow'], ['name' => 'Unused'], ['name' => 'Kept'])->create();
    collect([$hollow, $unused, $kept])->each(fn (FleetGroup $group) => $group->aircraft()->attach($aircraft));
    $kept->subfleets()->attach(Subfleet::factory()->create());
    Flight::factory()->create()->fleetGroups()->attach($hollow);
    Flight::factory()->create()->fleetGroups()->attach($kept);
    FlightBundle::factory()->create()->fleetGroups()->attach($hollow);

    aircraftOf($aircraft->subfleet)
        ->mountAction(TestAction::make(DeleteAction::class)->table($aircraft))
        ->assertMountedActionModalSee([
            '1 flight will then use the fleet of its bundle',
            '1 bundle will have no usable subfleet or aircraft left',
            'This fleet group will have no usable subfleet or aircraft left: Hollow.',
        ])
        ->assertMountedActionModalDontSee(['Unused', 'Kept']);
});

it('counts the aircraft listed one by one that go with their subfleet', function (): void {
    $subfleet = Subfleet::factory()->create();
    $aircraft = Aircraft::factory()->create(['subfleet_id' => $subfleet->id]);
    Flight::factory()->create()->assignedAircraft()->attach($aircraft);
    Flight::factory()->create()->subfleets()->attach($subfleet);
    $both = Flight::factory()->create();
    $both->subfleets()->attach($subfleet);
    $both->assignedAircraft()->attach($aircraft);
    $group = FleetGroup::factory()->create(['name' => 'Hollow']);
    $group->aircraft()->attach($aircraft);
    Flight::factory()->create()->fleetGroups()->attach($group);

    $warning = [ARE_YOU_SURE, '4 flights will then use the fleet of their bundle', 'aircraft left: Hollow.'];

    Livewire::test(ListSubfleets::class)
        ->mountAction(TestAction::make(DeleteAction::class)->table($subfleet))
        ->assertMountedActionModalSee($warning);
    bulkDelete(Livewire::test(ListSubfleets::class), new Collection([$subfleet]))->assertMountedActionModalSee($warning);
    Livewire::test(EditSubfleet::class, ['record' => $subfleet->id])
        ->mountAction(TestAction::make(DeleteAction::class)->schemaComponent(schema: 'saveBar'))
        ->assertMountedActionModalSee($warning);
});

it('does not warn while a list keeps another usable entry', function (): void {
    $aircraft = Aircraft::factory()->create();
    $group = FleetGroup::factory()->create();
    $group->subfleets()->attach(Subfleet::factory()->create());
    $attach = [
        fn (Flight $flight) => $flight->assignedAircraft()->attach(Aircraft::factory()->create()),
        fn (Flight $flight) => $flight->subfleets()->attach($aircraft->subfleet),
        fn (Flight $flight) => $flight->fleetGroups()->attach($group),
    ];
    foreach ($attach as $other) {
        $flight = Flight::factory()->create();
        $flight->assignedAircraft()->attach($aircraft);
        $other($flight);
    }

    aircraftOf($aircraft->subfleet)
        ->mountAction(TestAction::make(DeleteAction::class)->table($aircraft))
        ->assertMountedActionModalSee(ARE_YOU_SURE)
        ->assertMountedActionModalDontSee([OPENS, 'usable']);
});

it('warns when the other entries are already deleted', function (): void {
    $aircraft = Aircraft::factory()->create();
    $flight = Flight::factory()->create();
    $flight->assignedAircraft()->attach([$aircraft->id, ($gone = Aircraft::factory()->create())->id]);
    $flight->fleetGroups()->attach(FleetGroup::factory()->create());
    $gone->subfleet->delete();

    aircraftOf($aircraft->subfleet)
        ->mountAction(TestAction::make(DeleteAction::class)->table($aircraft))
        ->assertMountedActionModalSee('1 flight will then use');
});

it('warns about a list that only the whole selection empties', function (): void {
    $subfleet = Subfleet::factory()->create();
    $aircraft = Aircraft::factory()->count(2)->create(['subfleet_id' => $subfleet->id]);
    Flight::factory()->create()->assignedAircraft()->attach($aircraft);

    bulkDelete(aircraftOf($subfleet), $aircraft->take(1))->assertMountedActionModalDontSee(OPENS);
    bulkDelete(aircraftOf($subfleet), $aircraft)
        ->assertMountedActionModalSee('1 flight will then use')
        ->callMountedAction();

    expect(Aircraft::count())->toBe(0);
});

it('warns on a permanent delete, but not for what is already deleted', function (): void {
    $subfleets = Subfleet::factory()->count(2)->create();
    $subfleets->each(fn (Subfleet $subfleet) => Flight::factory()->create()->subfleets()->attach($subfleet));
    $subfleets[1]->delete();
    $list = fn (): Testable => Livewire::test(ListSubfleets::class)->filterTable('trashed', true);

    bulkDelete($list(), $subfleets, ForceDeleteBulkAction::class)
        ->assertMountedActionModalSee([ARE_YOU_SURE, '1 flight will then use']);
    $list()->mountAction(TestAction::make(ForceDeleteAction::class)->table($subfleets[1]))
        ->assertMountedActionModalSee(ARE_YOU_SURE)
        ->assertMountedActionModalDontSee(OPENS);

    $aircraft = Aircraft::factory()->count(2)->create(['subfleet_id' => $subfleets[0]->id]);
    $aircraft->each(fn (Aircraft $one) => Flight::factory()->create()->assignedAircraft()->attach($one));
    $aircraft[1]->delete();

    bulkDelete(aircraftOf($subfleets[0])->filterTable('trashed', true), $aircraft, ForceDeleteBulkAction::class)
        ->assertMountedActionModalSee('1 flight will then use');
});

it('counts once per render with the same queries for any selection, and only in an open modal', function (): void {
    $subfleets = Subfleet::factory()->count(6)->create();
    $subfleets->each(function (Subfleet $subfleet): void {
        $group = FleetGroup::factory()->create();
        $group->subfleets()->attach($subfleet);
        Flight::factory()->create()->fleetGroups()->attach($group);
        Aircraft::factory()->create(['subfleet_id' => $subfleet->id]);
    });
    $page = fn (int $selected): Testable => Livewire::test(ListSubfleets::class)
        ->selectTableRecords($subfleets->take($selected)->modelKeys());
    $render = fn (int $selected): int => warningQueries(
        fn () => $page($selected)->mountAction(TestAction::make(DeleteBulkAction::class)->table()->bulk())
            ->assertMountedActionModalSee('will then use')
    );

    expect(warningQueries(fn () => $page(6)->call('$refresh')))->toBe(0)
        ->and(warningQueries(fn () => Livewire::test(EditAircraft::class, [
            'record' => $subfleets[0]->allAircraft()->sole()->id, 'parentRecord' => $subfleets[0],
        ])))->toBe(0)
        // Flights, bundles and groups.
        ->and($render(1))->toBe(3)
        ->and($render(6))->toBe(3);
});
