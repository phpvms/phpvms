<?php

declare(strict_types=1);

use App\Enums\AircraftStatus;
use App\Filament\Resources\Subfleets\Pages\CreateSubfleet;
use App\Filament\Resources\Subfleets\Pages\EditSubfleet;
use App\Filament\Resources\Subfleets\Resources\Aircraft\Pages\CreateAircraft;
use App\Filament\Resources\Subfleets\Resources\Aircraft\Pages\EditAircraft;
use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\Subfleet;
use Database\Seeders\RolesPermissionsSeeder;
use Livewire\Livewire;

/**
 * The subfleet's identity is read in the edit page's overview and edited in its
 * drawer, so those fields are dropped from the edit form — but the create page
 * has no overview and still needs them inline. Losing them from both is silent:
 * the form just renders without them and creation fails on a NOT NULL column.
 * The aircraft's identity is inline on both pages.
 */
beforeEach(function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    createAdminUser();
});

it('keeps the subfleet identity fields on the create form', function (): void {
    $component = Livewire::test(CreateSubfleet::class)->assertSuccessful();

    foreach (['airline_id', 'type', 'name'] as $field) {
        $component->assertFormFieldExists($field);
    }
});

it('drops the subfleet identity fields from the edit form', function (): void {
    $subfleet = Subfleet::factory()->create();

    $component = Livewire::test(EditSubfleet::class, ['record' => $subfleet->getRouteKey()])
        ->assertSuccessful();

    foreach (['airline_id', 'name', 'type', 'hub_id'] as $field) {
        $component->assertFormFieldDoesNotExist($field);
    }

    $component->assertSee($subfleet->type);
});

it('edits the subfleet home airport in the identity drawer', function (): void {
    $originalAirport = Airport::factory()->create();
    $newAirport = Airport::factory()->create();
    $subfleet = Subfleet::factory()->create(['hub_id' => $originalAirport->id]);

    Livewire::test(EditSubfleet::class, ['record' => $subfleet->getRouteKey()])
        ->mountAction('edit', ['recordKey' => $subfleet->getRouteKey()])
        ->assertActionDataSet(['hub_id' => $originalAirport->id])
        ->set('mountedActions.0.data.hub_id', $newAirport->id)
        ->call('callMountedAction')
        ->assertHasNoActionErrors();

    expect($subfleet->fresh()->hub_id)->toBe($newAirport->id);
});

it('keeps the aircraft identity fields on the create form', function (): void {
    $subfleet = Subfleet::factory()->create();

    $component = Livewire::test(CreateAircraft::class, ['parentRecord' => $subfleet])
        ->assertSuccessful();

    foreach (['name', 'registration', 'icao', 'status'] as $field) {
        $component->assertFormFieldExists($field);
    }
});

/**
 * The ICAO picker is backed by the SimBrief airframes table, which never holds
 * types SimBrief does not list, so a typed code has to be accepted on its own.
 */
it('edits the aircraft identity in the page form, with an icao simbrief does not list', function (): void {
    $aircraft = Aircraft::factory()->create(['icao' => 'B738']);

    Livewire::test(EditAircraft::class, [
        'record'       => $aircraft->getRouteKey(),
        'parentRecord' => $aircraft->subfleet,
    ])
        ->assertActionDoesNotExist('edit')
        ->assertSchemaStateSet(['name' => $aircraft->name, 'registration' => $aircraft->registration, 'icao' => 'B738'])
        ->fillForm(['name' => 'Renamed', 'registration' => 'N1NEW', 'icao' => 'C172', 'status' => AircraftStatus::STORED])
        ->call('save')
        ->assertHasNoFormErrors()
        // The heading follows the save without a reload.
        ->assertSeeInOrder(['N1NEW', 'C172']);

    expect($aircraft->fresh())
        ->name->toBe('Renamed')
        ->registration->toBe('N1NEW')
        ->icao->toBe('C172')
        ->status->toBe(AircraftStatus::STORED);
});
