<?php

declare(strict_types=1);

use App\Enums\PirepState;
use App\Filament\Resources\FlightBundles\Pages\EditFlightBundle;
use App\Filament\Resources\FlightBundles\RelationManagers\FlightsRelationManager;
use App\Filament\Resources\FlightBundles\Resources\Flight\FlightResource;
use App\Filament\Resources\Pireps\Pages\ListPireps;
use App\Filament\Resources\Pireps\PirepResource;
use App\Filament\Resources\Subfleets\Pages\EditSubfleet;
use App\Filament\Resources\Subfleets\RelationManagers\AircraftRelationManager;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\Flight;
use App\Models\FlightBundle;
use App\Models\Pirep;
use App\Models\Subfleet;
use App\Models\User;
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

it('shows the airport ICAO in the admin pireps list and pirep view', function (): void {
    $pirep = Pirep::factory()->create([
        'state'          => PirepState::PENDING,
        'dpt_airport_id' => $this->airport->id,
        'arr_airport_id' => $this->airport->id,
    ]);

    Livewire::test(ListPireps::class)
        ->assertCanSeeTableRecords([$pirep])
        ->assertSeeText('VHHH → VHHH')
        ->assertDontSeeText('okXYmcTgaLmK');

    $this->get(PirepResource::getUrl('view', ['record' => $pirep]))
        ->assertSuccessful()
        ->assertSeeText('VHHH')
        ->assertDontSee('okXYmcTgaLmK', false);
});

it('shows the airport ICAO in admin global search details', function (): void {
    $flight = Flight::factory()->create([
        'dpt_airport_id' => $this->airport->id,
        'arr_airport_id' => $this->airport->id,
    ]);
    $pirep = Pirep::factory()->create([
        'dpt_airport_id' => $this->airport->id,
        'arr_airport_id' => $this->airport->id,
    ]);

    expect(array_values(FlightResource::getGlobalSearchResultDetails($flight)))->toBe(['VHHH', 'VHHH'])
        ->and(array_values(PirepResource::getGlobalSearchResultDetails($pirep)))->toBe(['VHHH', 'VHHH']);
});

it('shows the home airport ICAO in the admin users table', function (): void {
    $user = User::factory()->create(['home_airport_id' => $this->airport->id]);

    Livewire::test(ListUsers::class)
        ->assertCanSeeTableRecords([$user])
        ->assertDontSeeText('okXYmcTgaLmK');
});

it('shows the airport ICAO in the admin aircraft table', function (): void {
    $subfleet = Subfleet::factory()->create();
    Aircraft::factory()->create([
        'subfleet_id' => $subfleet->id,
        'hub_id'      => $this->airport->id,
        'airport_id'  => $this->airport->id,
    ]);

    Livewire::test(AircraftRelationManager::class, [
        'ownerRecord' => $subfleet,
        'pageClass'   => EditSubfleet::class,
    ])
        ->assertSeeText('VHHH')
        ->assertDontSeeText('okXYmcTgaLmK');
});
