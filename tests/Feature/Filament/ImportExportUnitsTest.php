<?php

declare(strict_types=1);

use App\Filament\Exports\AircraftExporter;
use App\Filament\Exports\FlightExporter;
use App\Filament\Imports\AircraftImporter;
use App\Filament\Imports\FlightImporter;
use App\Models\Aircraft;
use App\Models\Flight;
use Filament\Actions\Exports\Models\Export;
use Filament\Actions\Imports\Models\Import;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Exports the record, wipes the stored values, imports the exported row again.
 *
 * @param array<string, string> $columns import column => export column
 */
function reimport(Model $record, string $exporter, string $importer, array $columns, array $wipe): object
{
    $names = array_values($columns);
    $export = new $exporter(new Export(), array_combine($names, $names), []);
    $row = array_combine(array_keys($columns), $export($record->fresh()));

    DB::table($record->getTable())->where('id', $record->getKey())->update(array_fill_keys($wipe, null));

    new $importer(new Import(), array_combine(array_keys($columns), array_keys($columns)), [])($row);

    return DB::table($record->getTable())->where('id', $record->getKey())->first();
}

it('keeps aircraft weights and fuel through an export and import in kg', function (): void {
    updateSetting('units.weight', 'kg');
    updateSetting('units.fuel', 'kg');
    $aircraft = Aircraft::factory()->create();
    $stored = ['dow' => 90000, 'zfw' => 100000, 'mtow' => 150000, 'mlw' => 120000, 'fuel_onboard' => 5000];
    DB::table('aircraft')->where('id', $aircraft->id)->update($stored);

    $names = ['registration', ...array_keys($stored)];
    $after = reimport($aircraft, AircraftExporter::class, AircraftImporter::class, array_combine($names, $names), array_keys($stored));

    foreach ($stored as $column => $value) {
        expect((float) $after->{$column})->toEqualWithDelta($value, 0.05, $column);
    }
});

it('keeps the flight distance through an export and import in km', function (): void {
    updateSetting('units.distance', 'km');
    $flight = Flight::factory()->create(['distance' => 1000, 'days' => 0, 'route_code' => null, 'route_leg' => null]);

    $after = reimport($flight, FlightExporter::class, FlightImporter::class, [
        'airline'       => 'airline.icao',
        'flight_number' => 'flight_number',
        'dpt_airport'   => 'dpt_airport.icao',
        'arr_airport'   => 'arr_airport.icao',
        'route_code'    => 'route_code',
        'route_leg'     => 'route_leg',
        'days'          => 'days',
        'distance'      => 'distance',
    ], ['distance']);

    expect((float) $after->distance)->toEqualWithDelta(1000, 0.05);
});
