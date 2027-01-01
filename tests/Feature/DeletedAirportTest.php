<?php

declare(strict_types=1);

use App\Contracts\Metar as MetarProvider;
use App\Enums\PirepFieldSource;
use App\Enums\PirepState;
use App\Features\Dashboard\Livewire\NextFlight;
use App\Features\Profile\Actions\PilotRouteMap;
use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\Flight;
use App\Models\Pirep;
use App\Models\Subfleet;
use App\Models\User;
use App\Services\AirportService;
use App\Services\PirepService;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Modules\PhpvmsWidgets\Livewire\Weather;
use Modules\PhpvmsWidgets\Providers\PhpvmsWidgetsServiceProvider;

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
