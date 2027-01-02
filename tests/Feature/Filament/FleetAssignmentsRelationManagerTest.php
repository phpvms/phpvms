<?php

declare(strict_types=1);

use App\Features\Fleet\Actions\AssignFleet;
use App\Features\Fleet\Data\FleetSelection;
use App\Features\Fleet\Enums\FleetAssignMode;
use App\Features\Fleet\Enums\FleetOwner;
use App\Filament\RelationManagers\FleetAssignmentsRelationManager;
use App\Filament\Resources\FlightBundles\Pages\EditFlightBundle;
use App\Filament\Resources\FlightBundles\Resources\Flight\Pages\EditFlight;
use App\Filament\Resources\Subfleets\Pages\EditSubfleet;
use App\Models\Aircraft;
use App\Models\FleetAssignment;
use App\Models\FleetGroup;
use App\Models\Flight;
use App\Models\FlightBundle;
use App\Models\Subfleet;
use App\Models\User;
use Database\Seeders\RolesPermissionsSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    $this->actingAs(createAdminUser());
});

dataset('list owners', [
    'flight' => [fn (): Flight => Flight::factory()->create()],
    'bundle' => [fn (): FlightBundle => FlightBundle::factory()->create()],
]);

function fleetList(Flight|FlightBundle $owner): Testable
{
    return Livewire::test(FleetAssignmentsRelationManager::class, [
        'ownerRecord' => $owner,
        'pageClass'   => $owner instanceof Flight ? EditFlight::class : EditFlightBundle::class,
    ]);
}

function listFleet(Flight|FlightBundle $owner, FleetSelection $selection): void
{
    app(AssignFleet::class)->handle(
        $owner instanceof Flight ? FleetOwner::Flight : FleetOwner::Bundle,
        [$owner->id],
        $selection,
        FleetAssignMode::Add,
    );
}

it('lists groups, subfleets and aircraft in one table', function (Flight|FlightBundle $owner): void {
    $subfleet = Subfleet::factory()->hasAircraft(3)->create();
    $partial = Subfleet::factory()->hasAircraft(2)->create();
    $group = FleetGroup::factory()->create(['name' => 'Long haul']);
    $group->subfleets()->attach($subfleet);
    // One aircraft the group's subfleet already covers, and one it does not.
    $group->aircraft()->attach([$subfleet->allAircraft()->first()->id, $partial->allAircraft()->first()->id]);
    $aircraft = $partial->allAircraft()->latest('id')->firstOrFail();
    listFleet($owner, new FleetSelection([$subfleet->id], [$aircraft->id], [$group->id]));

    $entry = fn (string $column): FleetAssignment => $owner->fleetAssignments()->whereNotNull($column)->sole();

    fleetList($owner)
        ->assertCanSeeTableRecords($owner->fleetAssignments)
        ->assertCountTableRecords(3)
        ->assertTableColumnFormattedStateSet('kind', 'Fleet Group', $entry('group_id'))
        ->assertTableColumnFormattedStateSet('kind', 'Subfleet', $entry('subfleet_id'))
        ->assertTableColumnFormattedStateSet('kind', 'Aircraft', $entry('aircraft_id'))
        ->assertTableColumnStateSet('name', 'Long haul', $entry('group_id'))
        ->assertTableColumnStateSet('aircraft_count', 4, $entry('group_id'))
        ->assertTableColumnStateSet('aircraft_count', 3, $entry('subfleet_id'))
        ->assertTableColumnStateSet('aircraft_count', 1, $entry('aircraft_id'))
        ->assertSee($subfleet->name)
        ->assertSee($aircraft->registration);
})->with('list owners');

it('reads the list in a constant number of queries', function (): void {
    $flight = Flight::factory()->create();
    $queries = function () use ($flight): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        fleetList($flight)->assertSuccessful();
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    };
    $add = function (int $count) use ($flight): void {
        $groups = FleetGroup::factory()->count($count)->create();
        $groups->each(fn (FleetGroup $group) => $group->subfleets()->attach(Subfleet::factory()->hasAircraft(1)->create()));
        $groups->each(fn (FleetGroup $group) => $group->aircraft()->attach(Aircraft::factory()->create()));
        listFleet($flight, new FleetSelection(
            Subfleet::factory()->count($count)->create()->modelKeys(),
            Aircraft::factory()->count($count)->create()->modelKeys(),
            $groups->modelKeys(),
        ));
    };

    $add(1);
    $queries();
    $few = $queries();
    $add(2);

    expect($queries())->toBe($few);
});

it('does not list a deleted subfleet or aircraft', function (Flight|FlightBundle $owner): void {
    $subfleet = Subfleet::factory()->create();
    $aircraft = Aircraft::factory()->create();
    $orphan = Aircraft::factory()->create();
    listFleet($owner, new FleetSelection([$subfleet->id], [$aircraft->id, $orphan->id]));
    $subfleet->delete();
    $aircraft->delete();
    $orphan->subfleet->delete();

    fleetList($owner)->assertCountTableRecords(0);
})->with('list owners');

it('says what an empty list means', function (): void {
    fleetList(Flight::factory()->create())->assertSee('This flight uses the fleet of its bundle');
    fleetList(FlightBundle::factory()->create())->assertSee("Flights of this bundle without a list of their own can be flown by their airline's fleet or the whole fleet");
});

it('explains the same when the list holds only empty groups', function (Flight|FlightBundle $owner): void {
    $explanation = __($owner instanceof Flight ? 'filament.fleet_list.empty_flight' : 'filament.fleet_list.empty_bundle');
    listFleet($owner, new FleetSelection(groupIds: [FleetGroup::factory()->create()->id]));

    fleetList($owner)->assertCountTableRecords(1)->assertSee($explanation);

    listFleet($owner, new FleetSelection([Subfleet::factory()->create()->id]));

    fleetList($owner)->assertCountTableRecords(2)->assertDontSee($explanation);
})->with('list owners');

it('assigns a subfleet without creating a group', function (Flight|FlightBundle $owner): void {
    $subfleet = Subfleet::factory()->create(['airline_id' => null]);

    fleetList($owner)
        ->callAction(TestAction::make('assign_fleet')->table(), ['subfleet_ids' => [$subfleet->id]])
        ->assertHasNoActionErrors()
        ->assertNotified('Fleet added.')
        ->assertDispatched(FleetAssignmentsRelationManager::UPDATED)
        ->assertCountTableRecords(1);

    expect($owner->subfleets()->pluck('subfleets.id')->all())->toBe([$subfleet->id])
        ->and(FleetGroup::count())->toBe(0);
})->with('list owners');

it('assigns a mix from one modal and removes one entry', function (Flight|FlightBundle $owner): void {
    $subfleet = Subfleet::factory()->create();
    $aircraft = Aircraft::factory()->create();
    $group = FleetGroup::factory()->create();

    fleetList($owner)
        ->callAction(TestAction::make('assign_fleet')->table(), [
            'group_ids'    => [$group->id],
            'subfleet_ids' => [$subfleet->id],
            'aircraft_ids' => [$aircraft->id],
        ])
        ->assertHasNoActionErrors()
        ->callAction(TestAction::make('delete')->table($owner->fleetAssignments()->where('aircraft_id', $aircraft->id)->sole()))
        ->assertHasNoActionErrors()
        ->assertCountTableRecords(2);

    expect($owner->assignedAircraft()->count())->toBe(0)
        ->and($owner->subfleets()->count())->toBe(1)
        ->and($owner->fleetGroups()->count())->toBe(1)
        ->and($aircraft->fresh())->not->toBeNull();
})->with('list owners');

it('refuses to assign nothing, or an aircraft that does not exist', function (): void {
    $flight = Flight::factory()->create();

    fleetList($flight)
        ->callAction(TestAction::make('assign_fleet')->table(), [])
        ->assertHasActionErrors(['group_ids'])
        ->assertMountedActionModalSee('Choose at least one group, subfleet or aircraft.');

    fleetList($flight)
        ->callAction(TestAction::make('assign_fleet')->table(), ['aircraft_ids' => [999]])
        ->assertHasActionErrors(['aircraft_ids.0']);

    expect($flight->fleetAssignments()->count())->toBe(0);
});

it('warns before the last usable entry is removed', function (Flight|FlightBundle $owner, string $warning): void {
    [$first, $second] = Subfleet::factory()->count(2)->create();
    // A group with nothing in it does not keep the list in use.
    listFleet($owner, new FleetSelection([$first->id, $second->id], [], [FleetGroup::factory()->create()->id]));
    $entry = fn (Subfleet $subfleet): FleetAssignment => $owner->fleetAssignments()->where('subfleet_id', $subfleet->id)->sole();

    fleetList($owner)
        ->mountAction(TestAction::make('delete')->table($entry($first)))
        ->assertMountedActionModalDontSee($warning, false);

    fleetList($owner)
        ->selectTableRecords([$entry($first)->id, $entry($second)->id])
        ->mountAction(TestAction::make('delete')->table()->bulk())
        ->assertMountedActionModalSee($warning, false);

    $entry($second)->delete();

    fleetList($owner)
        ->mountAction(TestAction::make('delete')->table($entry($first)))
        ->assertMountedActionModalSee($warning, false);
})->with([
    'flight' => [fn (): Flight => Flight::factory()->create(), '1 flight will then use the fleet of its bundle'],
    'bundle' => [fn (): FlightBundle => FlightBundle::factory()->create(), 'Flights of this bundle without a list of their own will then be open to'],
]);

it('only lets an admin who may edit the flight change its list', function (): void {
    $flight = Flight::factory()->create();
    listFleet($flight, new FleetSelection([Subfleet::factory()->create()->id]));
    // The policies only apply while the panel is serving.
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Filament::setServingStatus();
    $this->actingAs(User::factory()->create());

    fleetList($flight)
        ->assertActionHidden(TestAction::make('assign_fleet')->table())
        ->assertActionHidden(TestAction::make('delete')->table($flight->fleetAssignments()->sole()));
});

it('counts the fleet a flight and a bundle really accept', function (): void {
    updateSetting('operations.only_company_aircraft', false);
    $whole = Subfleet::factory()->hasAircraft(3)->create();
    $partial = Subfleet::factory()->hasAircraft(2)->create();
    $group = FleetGroup::factory()->create();
    $group->subfleets()->attach($whole);
    $group->aircraft()->attach($partial->allAircraft()->first());
    $bundle = FlightBundle::factory()->create();
    listFleet($bundle, new FleetSelection(groupIds: [$group->id]));
    // No list of its own, so the bundle's applies.
    $flight = Flight::factory()->create(['bundle_id' => $bundle->id]);

    $figure = fn (string $page, array $parameters, string $label): string => (string) collect(
        invade(Livewire::test($page, $parameters)->instance())->getSubheading()->getData()['figures']
    )->firstWhere('label', $label)['value'];

    expect($figure(EditFlight::class, ['record' => $flight->id, 'parentRecord' => $bundle], 'Subfleets'))->toBe('2')
        ->and($figure(EditSubfleet::class, ['record' => $whole->id], 'Flights'))->toBe('1')
        ->and($figure(EditSubfleet::class, ['record' => $partial->id], 'Flights'))->toBe('1');

    $card = fn (FlightBundle $bundle): array => collect(
        invade(Livewire::test(EditFlightBundle::class, ['record' => $bundle->id])->instance())->summaryCards()
    )->firstWhere('label', 'Subfleets');

    expect($card($bundle))->toMatchArray(['value' => '2', 'note' => '4 tails'])
        ->and($card(FlightBundle::factory()->create()))->toMatchArray(['value' => 'Any', 'note' => 'No list of its own']);
});
