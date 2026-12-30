<?php

declare(strict_types=1);

use App\Filament\Resources\Airlines\Pages\CreateAirline;
use App\Filament\Resources\Airlines\Pages\EditAirline;
use App\Filament\Resources\Airlines\Schemas\AirlineForm;
use App\Filament\Resources\Airports\Pages\EditAirport;
use App\Filament\Resources\Airports\Pages\ListAirports;
use App\Models\Airline;
use App\Models\Airport;
use Database\Seeders\RolesPermissionsSeeder;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;

beforeEach(function (): void {
    fakeAssetDisks();
    $this->seed(RolesPermissionsSeeder::class);
    $this->actingAs(createAdminUser());
});

it('saves the airlines of a hub from the airport page', function (): void {
    $airlines = Airline::factory()->count(2)->create();
    $airport = Airport::factory()->create(['hub' => true, 'country' => 'us']);

    Livewire::test(EditAirport::class, ['record' => $airport->id])
        ->fillForm(['airlines' => $airlines->pluck('id')->all()])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($airport->airlines()->count())->toBe(2);
});

it('shows the airlines picker only for a hub', function (): void {
    $airport = Airport::factory()->create(['hub' => false, 'country' => 'us']);

    Livewire::test(EditAirport::class, ['record' => $airport->id])
        ->assertFormFieldIsHidden('airlines')
        ->fillForm(['hub' => true])
        ->assertFormFieldIsVisible('airlines');
});

it('saves the airlines of a hub from the add-airports drawer', function (): void {
    $airline = Airline::factory()->create();

    Livewire::test(ListAirports::class)
        ->mountAction('addAirports')
        ->fillForm(['icao' => 'ZZZM', 'name' => 'Manual Field', 'lat' => 33.1, 'lon' => -84.2, 'hub' => true])
        ->fillForm(['airlines' => [$airline->id]])
        ->callMountedAction()
        ->assertHasNoFormErrors();

    expect(Airport::firstWhere('icao', 'ZZZM')->airlines()->pluck('airlines.id')->all())->toBe([$airline->id]);
});

it('saves and reloads the hubs of an airline', function (): void {
    $airline = Airline::factory()->create(['country' => 'us']);
    $kept = Airport::factory()->create(['hub' => true]);
    $dropped = Airport::factory()->create(['hub' => true]);
    $airline->hubs()->attach($dropped->id);

    Livewire::test(EditAirline::class, ['record' => $airline->id])
        ->assertFormSet(['hubs' => [$dropped->id]])
        ->fillForm(['hubs' => [$kept->id]])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertDispatched('save-bar-saved');

    expect($airline->hubs()->pluck('airports.id')->all())->toBe([$kept->id]);
});

it('saves the hubs of a new airline', function (): void {
    $hub = Airport::factory()->create(['hub' => true]);

    Livewire::test(CreateAirline::class)
        ->fillForm(['icao' => 'ZZZ', 'name' => 'New Air', 'hubs' => [$hub->id]])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Airline::firstWhere('icao', 'ZZZ')->hubs()->pluck('airports.id')->all())->toBe([$hub->id]);
});

it('never links an airport that is not a hub', function (): void {
    $airline = Airline::factory()->create();
    AirlineForm::persistHubs($airline, [Airport::factory()->create(['hub' => false])->id]);

    expect($airline->hubs()->count())->toBe(0);
});

it('neither saves nor loses unsaved hubs when a logo is uploaded', function (): void {
    $airline = Airline::factory()->create(['country' => 'us', 'logo' => null]);
    $hub = Airport::factory()->create(['hub' => true]);

    Livewire::test(EditAirline::class, ['record' => $airline->id])
        ->fillForm(['hubs' => [$hub->id]])
        ->set('data.logo', UploadedFile::fake()->image('logo.png', 64, 64))
        ->assertFormSet(['hubs' => [$hub->id]]);

    expect($airline->hubs()->count())->toBe(0);
});

it('keeps the link to a deleted airline when a hub is saved', function (): void {
    $airline = Airline::factory()->create();
    $airport = Airport::factory()->create(['hub' => true, 'country' => 'us']);
    $airport->airlines()->attach($airline->id);
    $airline->delete();

    Livewire::test(EditAirport::class, ['record' => $airport->id])
        ->fillForm(['name' => 'Renamed'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($airport->airlines()->withTrashed()->count())->toBe(1);
});
