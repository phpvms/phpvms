<?php

declare(strict_types=1);

use App\Filament\Exports\AircraftExporter;
use App\Filament\Exports\AirportExporter;
use App\Filament\Exports\ExpenseExporter;
use App\Filament\Exports\FareExporter;
use App\Filament\Exports\FlightExporter;
use App\Filament\Exports\SubfleetExporter;
use App\Filament\Imports\AircraftImporter;
use App\Filament\Imports\AirportImporter;
use App\Filament\Imports\ExpenseImporter;
use App\Filament\Imports\FareImporter;
use App\Filament\Imports\FlightImporter;
use App\Filament\Imports\SubfleetImporter;
use App\Models\Aircraft;
use App\Models\Airline;
use App\Models\Airport;
use App\Models\Bid;
use App\Models\Expense;
use App\Models\Fare;
use App\Models\Flight;
use App\Models\FlightBundle;
use App\Models\Rank;
use App\Models\Subfleet;
use App\Models\Typerating;
use App\Models\User;
use App\Services\FareService;
use Illuminate\Support\Facades\DB;

it('imports its own export back to the same data', function (string $model, string $exporter, string $importer, array $attributes): void {
    FlightBundle::query()->firstOrCreate(['name' => 'Default']);
    $record = $model::factory()->create($attributes);
    if ($record instanceof Flight || $record instanceof Subfleet) {
        app(FareService::class)->{$record instanceof Flight ? 'setForFlight' : 'setForSubfleet'}($record, Fare::factory()->create(), ['price' => 130, 'capacity' => 140]);
    }
    if ($record instanceof Flight) {
        $record->subfleets()->attach(Subfleet::factory()->create());
        $record->field_values()->create(['name' => 'Departure Gate', 'value' => '4']);
    }
    if ($record instanceof Subfleet) {
        $record->ranks()->attach(Rank::factory()->create(), ['acars_pay' => 50, 'manual_pay' => 40]);
        $record->typeratings()->attach(Typerating::create(['name' => 'B737', 'type' => 'B737']));
    }
    $table = new $model()->getTable();

    $file = exportCsv($exporter, $model::all());
    $before = file_get_contents($file);
    foreach (['flight_fare', 'flight_subfleet', 'flight_field_values', 'subfleet_fare', 'subfleet_rank', 'typerating_subfleet', $table] as $wipe) {
        if ($wipe === $table || $model === Flight::class && str_starts_with($wipe, 'flight_') || $model === Subfleet::class && str_contains($wipe, 'subfleet_')) {
            DB::table($wipe)->delete();
        }
    }

    $result = importCsv($importer, $file);

    expect($result['errors'])->toBe([])
        ->and(file_get_contents(exportCsv($exporter, $model::all())))->toBe($before);
})->with([
    'aircraft'  => [Aircraft::class, AircraftExporter::class, AircraftImporter::class, []],
    'airports'  => [Airport::class, AirportExporter::class, AirportImporter::class, ['id' => 'KORD', 'icao' => 'KORD', 'country' => 'us']],
    'blank hub' => [Airport::class, AirportExporter::class, AirportImporter::class, ['id' => 'KORD', 'icao' => 'KORD', 'hub' => false, 'country' => null]],
    'expenses'  => [Expense::class, ExpenseExporter::class, ExpenseImporter::class, ['flight_type' => ['J', 'F'], 'multiplier' => true]],
    'fares'     => [Fare::class, FareExporter::class, FareImporter::class, []],
    'off fare'  => [Fare::class, FareExporter::class, FareImporter::class, ['active' => false]],
    'flights'   => [Flight::class, FlightExporter::class, FlightImporter::class, []],
    'subfleets' => [Subfleet::class, SubfleetExporter::class, SubfleetImporter::class, []],
]);

it('keeps percentages and zeros in fare overrides, and refuses other text', function (): void {
    $subfleet = Subfleet::factory()->create();
    $fare = Fare::factory()->create(['code' => 'Y']);
    app(FareService::class)->setForSubfleet($subfleet, $fare, ['price' => '50%', 'cost' => '0', 'capacity' => '+10%']);

    $file = exportCsv(SubfleetExporter::class, Subfleet::all());
    $csv = file_get_contents($file);
    expect($csv)->toContain('Y?price=50%&cost=0&capacity=110%');

    $subfleet->fares()->detach();
    expect(importCsv(SubfleetImporter::class, $file)['errors'])->toBe([])
        ->and(file_get_contents(exportCsv(SubfleetExporter::class, Subfleet::all())))->toBe($csv);

    file_put_contents($file, str_replace('price=50%', 'price=cheap', $csv));
    expect(importCsv(SubfleetImporter::class, $file)['errors'])->toBe([__('filament.import_errors.fare_override', ['fare' => 'Y'])]);
});

it('exports a zero fare override on a flight', function (): void {
    $flight = Flight::factory()->create();
    app(FareService::class)->setForFlight($flight, Fare::factory()->create(['code' => 'Y']), ['price' => 0]);

    expect(file_get_contents(exportCsv(FlightExporter::class, Flight::all())))->toContain('Y?price=0');
});

it('keeps the same schedule in two bundles apart', function (array $options): void {
    $first = Flight::factory()->create();
    $second = $first->replicate();
    $second->bundle_id = FlightBundle::factory()->create()->id;
    $second->save();

    $bundles = [$first->bundle_id, $second->bundle_id];

    // One by one, so the exporter may load their relations.
    $flights = Flight::pluck('id')->map(fn (string $id): Flight => Flight::findOrFail($id));

    $file = exportCsv(FlightExporter::class, $flights);

    // Without delete-first, an empty system is where one row could overwrite the other.
    if ($options === []) {
        Flight::query()->forceDelete();
    }

    $result = importCsv(FlightImporter::class, $file, $options);

    expect($result['errors'])->toBe([])
        ->and(Flight::pluck('bundle_id')->all())->toEqualCanonicalizing($bundles);
})->with([
    'delete first' => [['deletePrevious' => 'all']],
    'add only'     => [[]],
]);

it('heads the flight export with the old column names', function (): void {
    $headers = str_getcsv((string) strtok(file_get_contents(exportCsv(FlightExporter::class, [])), "\n"), escape: '');

    expect($headers)->toContain('airline', 'flight_number', 'dpt_airport', 'arr_airport', 'alt_airport', 'dpt_time', 'subfleets', 'event_id', 'user_id', 'bundle_id', 'owner_type');
});

function flightsCsv(string ...$rows): string
{
    $path = tempnam(sys_get_temp_dir(), 'flights');
    file_put_contents($path, implode("\n", ['airline,flight_number,dpt_airport,arr_airport,flight_type,notes', ...$rows]));

    return $path;
}

beforeEach(function (): void {
    FlightBundle::query()->firstOrCreate(['name' => 'Default']);
    Airport::factory()->create(['id' => 'KAUS', 'icao' => 'KAUS', 'country' => 'us']);
    Airport::factory()->create(['id' => 'KJFK', 'icao' => 'KJFK', 'country' => 'us']);
});

it('updates only the flight of the airline in the row', function (): void {
    [$first, $second] = Airline::factory()->count(2)->create();
    $same = ['flight_number' => 5, 'dpt_airport_id' => 'KAUS', 'arr_airport_id' => 'KJFK', 'notes' => 'old'];
    $other = Flight::factory()->create([...$same, 'airline_id' => $first->id]);
    $target = Flight::factory()->create([...$same, 'airline_id' => $second->id]);

    importCsv(FlightImporter::class, flightsCsv("{$second->icao},5,KAUS,KJFK,J,new"));

    expect(Flight::count())->toBe(2)
        ->and($other->refresh()->notes)->toBe('old')
        ->and($target->refresh()->notes)->toBe('new');
});

it('creates an airline that does not exist, once', function (): void {
    importCsv(FlightImporter::class, flightsCsv('ZZZ,1,KAUS,KJFK,J,', 'ZZZ,2,KJFK,KAUS,J,'));

    expect(Airline::where('icao', 'ZZZ')->count())->toBe(1)
        ->and(Flight::where('airline_id', Airline::firstWhere('icao', 'ZZZ')->id)->count())->toBe(2);
});

it('deletes and imports nothing when one row is wrong', function (): void {
    $old = Flight::factory()->create();
    Bid::create(['user_id' => User::factory()->create()->id, 'flight_id' => $old->id]);

    $result = importCsv(FlightImporter::class, flightsCsv('ZZZ,1,KAUS,KJFK,J,', 'ZZZ,abc,KAUS,KJFK,J,'), ['deletePrevious' => 'all']);

    expect($result['success'])->toBe([])
        ->and($result['errors'])->toHaveCount(1)
        ->and($result['errors'][0])->toStartWith('Line 3: ')
        ->and(Flight::pluck('id')->all())->toBe([$old->id])
        ->and(Airline::where('icao', 'ZZZ')->exists())->toBeFalse()
        ->and(Bid::count())->toBe(1);
});

it('replaces the flights with a good file, and a second try of the job keeps them', function (): void {
    Flight::factory()->create();

    $result = importCsv(FlightImporter::class, flightsCsv('ZZZ,1,KAUS,KJFK,J,', 'ZZZ,2,KJFK,KAUS,J,'), ['deletePrevious' => 'all'], attempts: 2);

    expect($result['errors'])->toBe([])
        ->and($result['success'])->toHaveCount(2)
        ->and(Flight::pluck('flight_number')->sort()->values()->all())->toEqual([1, 2]);
});

it('refuses a flight type and a country it does not know', function (): void {
    $airport = tempnam(sys_get_temp_dir(), 'airports');
    file_put_contents($airport, "icao,name,country\nKORD,Chicago,Atlantis\n");

    expect(importCsv(FlightImporter::class, flightsCsv('ZZZ,1,KAUS,KJFK,0,'))['errors'])->toHaveCount(1)
        ->and(importCsv(AirportImporter::class, $airport)['errors'][0])->toContain('Unknown country "Atlantis"')
        ->and(Flight::count())->toBe(0);
});
