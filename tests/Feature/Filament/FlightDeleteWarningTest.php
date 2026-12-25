<?php

declare(strict_types=1);

use App\Features\Bids\Actions\PlaceBid;
use App\Filament\Resources\FlightBundles\Pages\EditFlightBundle;
use App\Filament\Resources\FlightBundles\RelationManagers\FlightsRelationManager;
use App\Models\Bid;
use App\Models\Flight;
use App\Models\FlightBundle;
use App\Models\User;
use Database\Seeders\RolesPermissionsSeeder;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function (): void {
    tourSettingsBaseline();
    $this->seed(RolesPermissionsSeeder::class);
    Filament::setCurrentPanel('admin');
    Filament::setServingStatus();
});

function flightList(FlightBundle $bundle)
{
    return Livewire::test(FlightsRelationManager::class, ['ownerRecord' => $bundle, 'pageClass' => EditFlightBundle::class]);
}

it('warns how many pilots and tours a delete takes with it, and still deletes', function (): void {
    ['user' => $tourPilot, 'flights' => $legs, 'aircraft' => $aircraft, 'bundle' => $bundle] = makeTour(2);
    app(PlaceBid::class)->handle($legs[0], $tourPilot, $aircraft);
    // A plain bid, so the two totals differ
    Bid::factory()->create(['user_id' => User::factory()->create()->id, 'flight_id' => $legs[1]->id]);
    $this->actingAs(createAdminUser());

    flightList($bundle)
        ->mountAction(TestAction::make(DeleteAction::class)->table($legs[1]))
        ->assertMountedActionModalSee([
            '2 pilots have a bid.',
            '1 tour in progress includes a flight being deleted.',
            'Restoring a flight does not bring its bids back.',
        ])
        ->callMountedAction();

    expect($legs[1]->refresh()->trashed())->toBeTrue()
        ->and(Bid::query()->where('flight_id', $legs[1]->id)->count())->toBe(0);
});

it('totals the whole selection for a bulk delete', function (): void {
    $bundle = FlightBundle::factory()->create();
    $flights = Flight::factory()->count(3)->create(['bundle_id' => $bundle->id]);
    $pilot = User::factory()->create(['airline_id' => $flights[0]->airline_id]);
    app(PlaceBid::class)->handle($flights[0], $pilot);
    app(PlaceBid::class)->handle($flights[1], User::factory()->create(['airline_id' => $flights[1]->airline_id]));
    app(PlaceBid::class)->handle($flights[2], User::factory()->create(['airline_id' => $flights[2]->airline_id]));
    $this->actingAs(createAdminUser());

    flightList($bundle)
        ->selectTableRecords($flights->modelKeys())
        ->mountAction(TestAction::make(DeleteBulkAction::class)->table()->bulk())
        ->assertMountedActionModalSee('3 pilots have a bid.')
        ->assertMountedActionModalDontSee('tour in progress');
});
