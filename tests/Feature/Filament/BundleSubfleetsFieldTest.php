<?php

declare(strict_types=1);

use App\Filament\Forms\Components\FleetPicker;
use App\Filament\RelationManagers\FleetAssignmentsRelationManager;
use App\Filament\Resources\FlightBundles\Pages\CreateFlightBundle;
use App\Filament\Resources\FlightBundles\Pages\EditFlightBundle;
use App\Filament\Resources\FlightBundles\Pages\ListFlightBundles;
use App\Filament\Resources\Tours\Pages\CreateTour;
use App\Models\Aircraft;
use App\Models\FleetGroup;
use App\Models\FlightBundle;
use App\Models\Subfleet;
use Database\Seeders\RolesPermissionsSeeder;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    $this->actingAs(createAdminUser());
});

it('searches aircraft on the server, by registration', function (): void {
    $wanted = Aircraft::factory()->create(['registration' => 'N737MX']);
    Aircraft::factory()->create(['registration' => 'G-ABCD']);
    // Never accepted, so not offered.
    Aircraft::factory()->create(['registration' => 'N737ZZ'])->subfleet->delete();

    [$groups, $subfleets, $aircraft] = FleetPicker::fields();

    expect([$groups->getName(), $subfleets->getName(), $aircraft->getName()])->toBe(['group_ids', 'subfleet_ids', 'aircraft_ids'])
        ->and(array_keys($aircraft->getSearchResults('737')))->toBe([$wanted->id])
        ->and(array_keys($aircraft->getSearchResults('n737m')))->toBe([$wanted->id])
        ->and($aircraft->getOptions())->toBe([]);
});

it('saves the fleet picked while creating a bundle', function (string $page, string $action): void {
    $subfleet = Subfleet::factory()->create();
    $aircraft = Aircraft::factory()->create();
    $group = FleetGroup::factory()->create();
    $data = [
        'name'         => 'With a fleet',
        'group_ids'    => [$group->id],
        'subfleet_ids' => [$subfleet->id],
        'aircraft_ids' => [$aircraft->id],
    ];

    $component = Livewire::test($page);
    $action === 'drawer'
        ? $component->callAction('create', $data)->assertHasNoActionErrors()
        : $component->fillForm($data)->call('create')->assertHasNoFormErrors();

    $bundle = FlightBundle::query()->where('name', 'With a fleet')->sole();

    expect($bundle->subfleets()->pluck('subfleets.id')->all())->toBe([$subfleet->id])
        ->and($bundle->assignedAircraft()->pluck('aircraft.id')->all())->toBe([$aircraft->id])
        ->and($bundle->fleetGroups()->pluck('fleet_groups.id')->all())->toBe([$group->id]);
})->with([
    'page'   => [CreateFlightBundle::class, 'page'],
    'tour'   => [CreateTour::class, 'page'],
    'drawer' => [ListFlightBundles::class, 'drawer'],
]);

it('leaves the fleet to its own table when editing', function (): void {
    $bundle = FlightBundle::factory()->create();
    $bundle->subfleets()->attach($subfleet = Subfleet::factory()->create());

    Livewire::test(EditFlightBundle::class, ['record' => $bundle->getRouteKey()])
        ->assertSee('Can be flown by')
        ->mountAction('edit')
        ->assertSchemaComponentDoesNotExist('subfleet_ids')
        ->setActionData(['name' => 'Renamed'])
        ->callMountedAction()
        ->assertHasNoActionErrors();

    expect($bundle->refresh()->name)->toBe('Renamed')
        ->and($bundle->subfleets()->pluck('subfleets.id')->all())->toBe([$subfleet->id])
        ->and(EditFlightBundle::getResource()::getRelations())->toContain(FleetAssignmentsRelationManager::class);
});
