<?php

declare(strict_types=1);

use App\Enums\AircraftStatus;
use App\Filament\Resources\Subfleets\Pages\EditSubfleet;
use App\Filament\Resources\Subfleets\RelationManagers\AircraftRelationManager;
use App\Filament\Resources\Subfleets\Resources\Aircraft\AircraftResource;
use App\Filament\Resources\Subfleets\Resources\Aircraft\Pages\EditAircraft;
use App\Models\Aircraft;
use App\Models\Subfleet;
use Database\Seeders\RolesPermissionsSeeder;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->subfleet = Subfleet::factory()->create();
    $this->maintenance = Aircraft::factory()->create([
        'subfleet_id' => $this->subfleet->id,
        'status'      => AircraftStatus::MAINTENANCE,
    ]);
    // Created second, so only the default sort can list it first.
    $this->active = Aircraft::factory()->create(['subfleet_id' => $this->subfleet->id]);
});

it('lists, opens and reactivates a maintenance aircraft in the admin', function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    $this->actingAs(createAdminUser());

    Livewire::test(AircraftRelationManager::class, [
        'ownerRecord' => $this->subfleet,
        'pageClass'   => EditSubfleet::class,
    ])->assertCanSeeTableRecords([$this->active, $this->maintenance], inOrder: true);

    // A real request, so the nested route binding resolves the record.
    $this->get(AircraftResource::getUrl('edit', ['subfleet' => $this->subfleet, 'record' => $this->maintenance]))
        ->assertOk();

    Livewire::test(EditAircraft::class, [
        'record'       => $this->maintenance->getRouteKey(),
        'parentRecord' => $this->subfleet,
    ])
        ->fillForm(['status' => AircraftStatus::ACTIVE])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($this->maintenance->refresh()->status)->toBe(AircraftStatus::ACTIVE);
});

it('keeps inactive aircraft away from pilots', function (): void {
    apiAs(createAdminUser());

    $fleet = $this->get('/api/fleet')->assertOk()->json('data');
    $subfleet = collect($fleet)->firstWhere('id', $this->subfleet->id);

    expect(array_column($subfleet['aircraft'], 'id'))->toBe([$this->active->id])
        ->and($this->subfleet->aircraft()->pluck('id')->all())->toBe([$this->active->id]);
});
