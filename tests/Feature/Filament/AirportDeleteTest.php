<?php

declare(strict_types=1);

use App\Filament\Resources\Airports\Pages\EditAirport;
use App\Filament\Resources\Airports\Pages\ListAirports;
use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\File;
use App\Models\Flight;
use App\Models\Pirep;
use App\Models\User;
use App\Services\AirportService;
use Database\Seeders\RolesPermissionsSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    $this->actingAs(createAdminUser());
    Storage::fake('public');
});

/** An airport with one stored file. */
function airportWithFile(): Airport
{
    $airport = Airport::factory()->create();
    $path = 'files/'.$airport->id.'.pdf';
    Storage::disk('public')->put($path, 'chart');
    File::factory()->create(['ref_model_type' => Airport::class, 'ref_model_id' => $airport->id, 'path' => $path]);

    return $airport;
}

function airportFileExists(Airport $airport): bool
{
    return Storage::disk('public')->exists('files/'.$airport->id.'.pdf')
        && File::where('ref_model_id', $airport->id)->exists();
}

it('counts what uses an airport', function (): void {
    $airport = Airport::factory()->create();
    $flights = Flight::factory()->count(2)->create(['dpt_airport_id' => $airport->id, 'arr_airport_id' => $airport->id]);
    User::factory()->create(['home_airport_id' => $airport->id, 'curr_airport_id' => $airport->id]);
    $usage = fn (): array => app(AirportService::class)->airportUsage([$airport->id]);

    expect($usage())->toBe(['flights' => 2, 'users' => 1]);

    $flights->first()->delete();
    expect($usage())->toBe(['flights' => 1, 'users' => 1]);
});

it('says what uses an airport before deleting it', function (): void {
    $airport = Airport::factory()->create();
    Flight::factory()->create(['dpt_airport_id' => $airport->id]);

    Livewire::test(ListAirports::class)
        ->mountAction(TestAction::make('delete')->table($airport))
        ->assertMountedActionModalSee('1 flight')
        ->callMountedAction();

    expect($airport->fresh()->trashed())->toBeTrue();
});

it('says what uses the airports before deleting them in bulk', function (): void {
    $airports = Airport::factory()->count(2)->create();
    Flight::factory()->create(['dpt_airport_id' => $airports[0]->id, 'arr_airport_id' => $airports[1]->id]);

    Livewire::test(ListAirports::class)
        ->selectTableRecords($airports->modelKeys())
        ->mountAction(TestAction::make('delete')->table()->bulk())
        ->assertMountedActionModalSee('1 flight')
        ->callMountedAction();

    expect(Airport::whereKey($airports->modelKeys())->count())->toBe(0);
});

it('refuses to permanently delete an airport in use', function (Closure $use, string $usage): void {
    $airport = airportWithFile();
    $use($airport->id);
    $airport->delete();

    Livewire::test(EditAirport::class, ['record' => $airport->id])
        ->callAction('forceDelete')
        ->assertNotified(Notification::make()
            ->title(__('airports.force_delete_in_use', ['airports' => $airport->icao]))
            ->body(__('airports.force_delete_usage', ['usage' => $usage]))
            ->danger());

    expect(Airport::withTrashed()->whereKey($airport->id)->exists())->toBeTrue()
        ->and(airportFileExists($airport))->toBeTrue();
})->with([
    'flight'        => [fn (string $id) => Flight::factory()->create(['alt_airport_id' => $id]), '1 flight'],
    'deleted PIREP' => [fn (string $id) => Pirep::factory()->create(['arr_airport_id' => $id])->delete(), '1 PIREP'],
    'aircraft hub'  => [fn (string $id) => Aircraft::factory()->create(['hub_id' => $id]), '1 aircraft'],
]);

it('refuses it for any code that deletes through the model', function (): void {
    $airport = Airport::factory()->create();
    Flight::factory()->create(['dpt_airport_id' => $airport->id]);

    expect($airport->forceDelete())->toBeFalse()
        ->and(Airport::find($airport->id))->not->toBeNull();
});

it('permanently deletes an unused airport and its files', function (): void {
    $airport = airportWithFile();
    $airport->delete();

    Livewire::test(EditAirport::class, ['record' => $airport->id])->callAction('forceDelete');

    expect(Airport::withTrashed()->whereKey($airport->id)->exists())->toBeFalse()
        ->and(File::where('ref_model_id', $airport->id)->exists())->toBeFalse();
    Storage::disk('public')->assertMissing('files/'.$airport->id.'.pdf');
});

it('skips airports in use in a bulk permanent delete', function (): void {
    [$used, $unused] = [airportWithFile(), airportWithFile()];
    Flight::factory()->create(['dpt_airport_id' => $used->id]);
    $used->delete();
    $unused->delete();

    Livewire::test(ListAirports::class)
        ->filterTable('trashed', false)
        ->selectTableRecords([$used->id, $unused->id])
        ->callAction(TestAction::make('forceDelete')->table()->bulk())
        ->assertNotified(__('airports.force_delete_in_use', ['airports' => $used->icao]));

    expect(Airport::withTrashed()->whereKey($used->id)->exists())->toBeTrue()
        ->and(airportFileExists($used))->toBeTrue()
        ->and(Airport::withTrashed()->whereKey($unused->id)->exists())->toBeFalse()
        ->and(airportFileExists($unused))->toBeFalse();
});
