<?php

declare(strict_types=1);

use App\Filament\RelationManagers\FaresRelationManager;
use App\Filament\Resources\FlightBundles\Resources\Flight\Pages\EditFlight;
use App\Filament\Resources\Subfleets\Pages\EditSubfleet;
use App\Models\Fare;
use App\Models\Flight;
use App\Models\Subfleet;
use Database\Seeders\RolesPermissionsSeeder;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    createAdminUser();
});

it('offers no auto-price overrides on flight fares and limits the others', function (): void {
    $fare = Fare::factory()->create();
    $flight = Flight::factory()->create();
    $flight->fares()->attach($fare);
    $subfleet = Subfleet::factory()->create();
    $subfleet->fares()->attach($fare);

    $onFlight = Livewire::test(FaresRelationManager::class, ['ownerRecord' => $flight, 'pageClass' => EditFlight::class]);
    foreach (['pivot.base_price', 'pivot.per_nm', 'pivot.multiplier'] as $column) {
        $onFlight->assertTableColumnHidden($column);
    }

    // flight_fare holds 10 characters.
    $onFlight->call('updateTableColumnState', 'pivot.price', (string) $fare->id, '12345678901');
    expect($flight->fares()->first()->pivot->price)->not->toBe('12345678901');

    $onSubfleet = Livewire::test(FaresRelationManager::class, ['ownerRecord' => $subfleet, 'pageClass' => EditSubfleet::class])
        ->assertTableColumnVisible('pivot.base_price');
    $onSubfleet->call('updateTableColumnState', 'pivot.per_nm', (string) $fare->id, '-1');

    expect($subfleet->fares()->first()->pivot->per_nm)->toBeNull();
});
