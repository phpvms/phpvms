<?php

declare(strict_types=1);

use App\Contracts\Metar as MetarProvider;
use App\Enums\PirepFieldSource;
use App\Enums\PirepState;
use App\Exceptions\AirportDeleted;
use App\Features\Dashboard\Livewire\NextFlight;
use App\Features\Profile\Actions\PilotRouteMap;
use App\Filament\Exports\FlightExporter;
use App\Filament\Imports\FlightImporter;
use App\Models\Aircraft;
use App\Models\Airline;
use App\Models\Airport;
use App\Models\Flight;
use App\Models\FlightBundle;
use App\Models\Pirep;
use App\Models\Subfleet;
use App\Models\User;
use App\Services\AirportService;
use App\Services\FlightService;
use App\Services\PirepService;
use Database\Seeders\RolesPermissionsSeeder;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Modules\PhpvmsWidgets\Livewire\Weather;
use Modules\PhpvmsWidgets\Providers\PhpvmsWidgetsServiceProvider;
use Tests\Support\RouteForgeTestHelpers as RF;

function deletedAirport(array $attributes = []): Airport
{
    $airport = Airport::factory()->create($attributes);
    $airport->delete();

    return $airport;
}

it('keeps a deleted airport on the records that use it', function (string $model, string $column, string $relation): void {
    $airport = Airport::factory()->create();
    $record = $model::factory()->create([$column => $airport->id]);
    $airport->delete();

    expect($record->fresh()->{$relation}?->name)->toBe($airport->name);
})->with([
    [Flight::class, 'dpt_airport_id', 'dpt_airport'],
    [Flight::class, 'arr_airport_id', 'arr_airport'],
    [Flight::class, 'alt_airport_id', 'alt_airport'],
    [Pirep::class, 'dpt_airport_id', 'dpt_airport'],
    [Pirep::class, 'arr_airport_id', 'arr_airport'],
    [Pirep::class, 'alt_airport_id', 'alt_airport'],
    [Aircraft::class, 'airport_id', 'airport'],
    [Aircraft::class, 'hub_id', 'home'],
    [Subfleet::class, 'hub_id', 'home'],
]);

it('finds an active airport before a deleted one', function (): void {
    deletedAirport(['id' => 'KAAA', 'icao' => 'KAAA']);
    expect(app(AirportService::class)->findAirport('kaaa')?->id)->toBe('KAAA');

    Airport::factory()->create(['id' => 'catalogId1', 'icao' => 'KAAA']);
    expect(app(AirportService::class)->findAirport('KAAA')?->id)->toBe('catalogId1');
});

it('shows the weather for a deleted current airport', function (): void {
    app()->register(PhpvmsWidgetsServiceProvider::class);
    $this->mock(MetarProvider::class)->shouldReceive('metar')->andReturn('');
    $airport = deletedAirport(['id' => 'CURR1', 'icao' => 'KCUR']);

    $this->actingAs(User::factory()->create(['curr_airport_id' => $airport->id]));

    Livewire::test(Weather::class, ['lazy' => false])->assertSet('icao', 'KCUR');
});

it('locates the pilot at a deleted airport on the next flight card', function (): void {
    $airport = deletedAirport();
    $this->actingAs(User::factory()->create(['curr_airport_id' => $airport->id]));

    $card = new NextFlight();

    expect($card->location()?->id)->toBe($airport->id);
});

it('draws routes to a deleted airport', function (): void {
    $from = Airport::factory()->create(['id' => 'KJFK', 'icao' => 'KJFK', 'lat' => 40.64, 'lon' => -73.78]);
    $to = deletedAirport(['id' => 'EGLL', 'icao' => 'EGLL', 'lat' => 51.48, 'lon' => -0.46]);
    $pilot = User::factory()->create();
    Pirep::factory()->create([
        'user_id'        => $pilot->id,
        'dpt_airport_id' => $from->id,
        'arr_airport_id' => $to->id,
        'state'          => PirepState::ACCEPTED,
    ]);

    expect(json_encode(app(PilotRouteMap::class)->handle($pilot)))->toContain('EGLL');
});

it('accepts a PIREP to a deleted airport without restoring it', function (bool $allowUnadded): void {
    updateSetting('airports.allow_unadded_airports', $allowUnadded);
    updateSetting('operations.restrict_aircraft_to_rank', false);

    $from = Airport::factory()->create();
    $to = deletedAirport(['id' => 'KAAA', 'icao' => 'KAAA']);
    $aircraft = Aircraft::factory()->create();
    $user = User::factory()->create();
    $count = Airport::withTrashed()->count();

    $pirep = app(PirepService::class)->prefile($user, [
        'airline_id'     => $aircraft->subfleet->airline_id,
        'aircraft_id'    => $aircraft->id,
        'dpt_airport_id' => $from->id,
        'arr_airport_id' => 'KAAA',
        'flight_time'    => 120,
        'source_name'    => 'phpunit',
    ]);

    expect($pirep->arr_airport_id)->toBe($to->id)
        ->and(Airport::find($to->id))->toBeNull()
        ->and(Airport::withTrashed()->count())->toBe($count);
})->with(['unadded airports allowed' => true, 'not allowed' => false]);

it('accepts a diversion to a deleted airport', function (): void {
    updateSetting('pireps.handle_diversion', true);
    Notification::fake();
    $diversion = deletedAirport();
    $pirep = Pirep::factory()->create(['aircraft_id' => Aircraft::factory()]);

    $service = app(PirepService::class);
    $service->create($pirep, [
        ['name' => 'Diversion Airport', 'value' => $diversion->id, 'source' => PirepFieldSource::ACARS],
    ]);
    $service->submit($pirep);

    expect($pirep->fresh()->arr_airport_id)->toBe($diversion->id)
        ->and(Airport::find($diversion->id))->toBeNull();
});

it('refuses a new flight to a deleted airport', function (string $column): void {
    $fields = [
        'airline_id'     => Airline::factory()->create()->id,
        'bundle_id'      => FlightBundle::factory()->create()->id,
        'flight_number'  => 100,
        'dpt_airport_id' => Airport::factory()->create()->id,
        'arr_airport_id' => Airport::factory()->create()->id,
        'hours'          => 2,
        'minutes'        => 0,
        'active'         => true,
    ];
    $deleted = deletedAirport();

    expect(fn () => app(FlightService::class)->createFlight([...$fields, $column => $deleted->id]))
        ->toThrow(AirportDeleted::class, __('airports.deleted', ['icao' => $deleted->icao]))
        ->and(Flight::count())->toBe(0);
})->with(['dpt_airport_id', 'arr_airport_id', 'alt_airport_id']);

it('refuses to move a flight to a deleted airport', function (): void {
    $flight = Flight::factory()->create();

    expect(fn () => app(FlightService::class)->updateFlight($flight, [
        'dpt_airport_id' => $flight->dpt_airport_id,
        'arr_airport_id' => deletedAirport()->id,
        'hours'          => 2,
        'minutes'        => 0,
        'active'         => true,
    ]))->toThrow(AirportDeleted::class);
});

it('still updates a flight whose airport was deleted', function (): void {
    $flight = Flight::factory()->create();
    Airport::find($flight->arr_airport_id)->delete();

    $updated = app(FlightService::class)->updateFlight($flight->fresh(), [
        'dpt_airport_id' => $flight->dpt_airport_id,
        'arr_airport_id' => $flight->arr_airport_id,
        'route'          => 'DCT NEW',
        'hours'          => 2,
        'minutes'        => 0,
        'active'         => true,
    ]);

    expect($updated->route)->toBe('DCT NEW');
});

it('imports an existing flight whose airport was deleted', function (): void {
    $flight = Flight::factory()->create();
    $file = exportCsv(FlightExporter::class, [$flight->fresh()]);
    Airport::find($flight->arr_airport_id)->delete();

    expect(importCsv(FlightImporter::class, $file)['errors'])->toBe([])
        ->and(Flight::count())->toBe(1);
});

it('deletes nothing when a replacing import has a flight to a deleted airport', function (): void {
    $flight = Flight::factory()->create();
    $file = exportCsv(FlightExporter::class, [$flight->fresh()]);
    $airport = Airport::find($flight->arr_airport_id);
    $airport->delete();

    expect(importCsv(FlightImporter::class, $file, ['deletePrevious' => 'all'])['errors'][0] ?? null)
        ->toContain(__('airports.deleted', ['icao' => $airport->icao]))
        ->and(Flight::find($flight->id))->not->toBeNull();
});

it('refuses a deleted home airport on registration', function (): void {
    updateSetting('operations.home_hubs_only', false);
    updateSetting('general.disable_registrations', false);
    updateSetting('general.invite_only_registrations', false);

    $this->post('/register', [
        'airline_id'      => Airline::factory()->create()->id,
        'home_airport_id' => deletedAirport()->id,
    ])->assertSessionHasErrors('home_airport_id');
});

it('saves a profile whose home airport was deleted, but not a new deleted one', function (bool $hubsOnly): void {
    updateSetting('operations.home_hubs_only', $hubsOnly);
    $home = deletedAirport(['hub' => true]);
    $pilot = User::factory()->create(['home_airport_id' => $home->id]);
    $put = fn (string $airportId) => $this->actingAs($pilot)->put(route('frontend.profile.update', $pilot), [
        'name'            => 'New Name',
        'email'           => $pilot->email,
        'airline_id'      => $pilot->airline_id,
        'home_airport_id' => $airportId,
    ]);

    $put($home->id)->assertSessionHasNoErrors();
    expect($pilot->refresh())->name->toBe('New Name')->home_airport_id->toBe($home->id);

    $put(deletedAirport(['hub' => true])->id)->assertSessionHasErrors('home_airport_id');
})->with(['hubs only' => true, 'any airport' => false]);

it('refuses a deleted airport in RouteForge', function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    $this->actingAs(createAdminUser());

    $payload = RF::batchPayload(Airline::factory()->create()->id, deletedAirport()->id, Airport::factory()->create()->id);

    $this->postJson('/admin/route-forge/api/lint', $payload)->assertJsonValidationErrors('origins.0');
});
