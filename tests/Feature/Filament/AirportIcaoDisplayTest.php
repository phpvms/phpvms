<?php

declare(strict_types=1);

use App\Filament\Resources\FlightBundles\Pages\EditFlightBundle;
use App\Filament\Resources\FlightBundles\RelationManagers\FlightsRelationManager;
use App\Models\Airport;
use App\Models\Flight;
use App\Models\FlightBundle;
use Database\Seeders\RolesPermissionsSeeder;
use Livewire\Livewire;

// An airport added from the catalog keeps the catalog's id, which is not its ICAO.
beforeEach(function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    $this->actingAs(createAdminUser());

    $this->airport = Airport::factory()->create(['id' => 'okXYmcTgaLmK', 'icao' => 'VHHH']);
});

it('shows the airport ICAO, not its id, in the admin schedules table', function (): void {
    $bundle = FlightBundle::factory()->create();
    $flight = Flight::factory()->create([
        'bundle_id'      => $bundle->id,
        'dpt_airport_id' => $this->airport->id,
        'arr_airport_id' => $this->airport->id,
    ]);

    Livewire::test(FlightsRelationManager::class, [
        'ownerRecord' => $bundle,
        'pageClass'   => EditFlightBundle::class,
    ])
        ->assertDontSeeText('okXYmcTgaLmK')
        ->searchTable('VHHH')
        ->assertCanSeeTableRecords([$flight]);
});
