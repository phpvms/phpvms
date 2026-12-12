<?php

use App\Contracts\ImportExport;
use App\Enums\AircraftStatus;
use App\Enums\ExpenseType;
use App\Enums\FareType;
use App\Enums\FlightType;
use App\Models\Aircraft;
use App\Models\Airline;
use App\Models\Airport;
use App\Models\Expense;
use App\Models\Fare;
use App\Models\Flight;
use App\Models\FlightBundle;
use App\Models\FlightFieldValue;
use App\Models\Rank;
use App\Models\Subfleet;
use App\Models\Typerating;
use App\Services\ExportService;
use App\Services\FareService;
use App\Services\ImportExport\AircraftExporter;
use App\Services\ImportExport\AirportExporter;
use App\Services\ImportExport\ExpenseExporter;
use App\Services\ImportExport\FlightExporter;
use App\Services\ImportExport\SubfleetExporter;
use App\Services\ImportExport\SubfleetImporter;
use App\Services\ImportService;
use App\Support\Days;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    Storage::fake('local');
});

/**
 * Add some of the basic data needed to properly import the flights.csv file
 */
function insertFlightsScaffoldData(): array
{
    $fareSvc = app(FareService::class);

    $al = [
        'icao' => 'VMS',
        'name' => 'phpVMS Airlines',
    ];

    $airline = Airline::firstWhere(['icao' => 'VMS']) ?? Airline::factory()->create($al);

    $subfleet = Subfleet::factory()->create(['type' => 'A32X']);

    // Add the economy class
    $fare_economy = Fare::factory()->create(['code' => 'Y', 'capacity' => 150]);
    $fareSvc->setForSubfleet($subfleet, $fare_economy);

    $fare_business = Fare::factory()->create(['code' => 'B', 'capacity' => 20]);
    $fareSvc->setForSubfleet($subfleet, $fare_business);

    // Add first class
    $fare_first = Fare::factory()->create(['code' => 'F', 'capacity' => 10]);
    $fareSvc->setForSubfleet($subfleet, $fare_first);

    return [$airline, $subfleet];
}

test('convert string to objects', function (): void {
    $tests = [
        [
            'input'    => '',
            'expected' => [],
        ],
        [
            'input'    => 'gate',
            'expected' => ['gate'],
        ],
        [
            'input'    => 'gate;cost index',
            'expected' => [
                'gate',
                'cost index',
            ],
        ],
        [
            'input'    => 'gate=B32;cost index=100',
            'expected' => [
                'gate'       => 'B32',
                'cost index' => '100',
            ],
        ],
        [
            'input'    => 'Y?price=200&cost=100; F?price=1200',
            'expected' => [
                'Y' => [
                    'price' => 200,
                    'cost'  => 100,
                ],
                'F' => [
                    'price' => 1200,
                ],
            ],
        ],
        [
            'input'    => 'Y?price&cost; F?price=1200',
            'expected' => [
                'Y' => [
                    'price',
                    'cost',
                ],
                'F' => [
                    'price' => 1200,
                ],
            ],
        ],
        [
            'input'    => 'Y; F?price=1200',
            'expected' => [
                0   => 'Y',
                'F' => [
                    'price' => 1200,
                ],
            ],
        ],
        [
            'input'    => 'Y?;F?price=1200',
            'expected' => [
                'Y' => [],
                'F' => [
                    'price' => 1200,
                ],
            ],
        ],
        [
            'input'    => 'Departure Gate=4;Arrival Gate=C61',
            'expected' => [
                'Departure Gate' => '4',
                'Arrival Gate'   => 'C61',
            ],
        ],
        // Blank values omitted
        [
            'input'    => 'gate; ',
            'expected' => [
                'gate',
            ],
        ],
    ];

    $importBaseClass = new ImportExport();

    foreach ($tests as $test) {
        $parsed = $importBaseClass->parseMultiColumnValues($test['input']);
        expect($parsed)->toEqual($test['expected']);
    }
});

test('convert object to string', function (): void {
    $tests = [
        [
            'input'    => '',
            'expected' => '',
        ],
        [
            'input'    => ['gate'],
            'expected' => 'gate',
        ],
        [
            'input' => [
                'gate',
                'cost index',
            ],
            'expected' => 'gate;cost index',
        ],
        [
            'input' => [
                'gate'       => 'B32',
                'cost index' => '100',
            ],
            'expected' => 'gate=B32;cost index=100',
        ],
        [
            'input' => [
                'Y' => [
                    'price' => 200,
                    'cost'  => 100,
                ],
                'F' => [
                    'price' => 1200,
                ],
            ],
            'expected' => 'Y?price=200&cost=100;F?price=1200',
        ],
        [
            'input' => [
                'Y' => [
                    'price',
                    'cost',
                ],
                'F' => [
                    'price' => 1200,
                ],
            ],
            'expected' => 'Y?price&cost;F?price=1200',
        ],
        [
            'input' => [
                'Y' => [
                    'price',
                    'cost',
                ],
                'F' => [],
            ],
            'expected' => 'Y?price&cost;F',
        ],
        [
            'input' => [
                0   => 'Y',
                'F' => [
                    'price' => 1200,
                ],
            ],
            'expected' => 'Y;F?price=1200',
        ],
        [
            'input' => [
                'Departure Gate' => '4',
                'Arrival Gate'   => 'C61',
            ],
            'expected' => 'Departure Gate=4;Arrival Gate=C61',
        ],
    ];

    $importBaseClass = new ImportExport();

    foreach ($tests as $test) {
        $parsed = $importBaseClass->objectToMultiString($test['input']);
        expect($parsed)->toEqual($test['expected']);
    }
});

test('aircraft exporter', function (): void {
    $aircraft = Aircraft::factory()->create();

    $exporter = new AircraftExporter();
    $exported = $exporter->export($aircraft);

    expect($exported['iata'])->toEqual($aircraft->iata)
        ->and($exported['icao'])->toEqual($aircraft->icao)
        ->and($exported['name'])->toEqual($aircraft->name)
        ->and($exported['zfw'])->toEqual($aircraft->zfw)
        ->and($exported['subfleet'])->toEqual($aircraft->subfleet->type);

    $importer = app(ImportService::class);
    $exporter = app(ExportService::class);

    $collection = collect([$aircraft]);
    $file = $exporter->exportAircraft($collection);

    $status = $importer->importAircraft($file, delete_previous: false);
    expect($status['success'])->toHaveCount(1)
        ->and($status['errors'])->toHaveCount(0);
});

test('airport exporter', function (): void {
    $airport_name = 'Adolfo Suárez Madrid–Barajas Airport';

    $airport = Airport::factory()->create([
        'name' => $airport_name,
    ]);

    $exporter = new AirportExporter();
    $exported = $exporter->export($airport);

    expect($exported['iata'])->toEqual($airport->iata)
        ->and($exported['icao'])->toEqual($airport->icao)
        ->and($exported['name'])->toEqual($airport->name);

    $importer = app(ImportService::class);
    $exporter = app(ExportService::class);
    $file = $exporter->exportAirports(collect([$airport]));
    $status = $importer->importAirports($file, delete_previous: false);

    expect($status['success'])->toHaveCount(1)
        ->and($status['errors'])->toHaveCount(0);
});

/**
 * The export is a file people diff and re-import, so the same flight has to
 * export the same bytes every time. `Flight::fares()` has no ordering of its
 * own, which left the order to the database -- postgres returned these two
 * rows one way round on one run and the other way on the next.
 *
 * The loaded relation is put into descending id order by hand because that
 * database order is the thing a test cannot steer: sqlite hands these back in
 * id order however they were attached, so attaching them backwards proves
 * nothing. Sorting rather than reversing matters -- reverse() is relative to
 * whatever the driver returned, so on the driver that returned `F;Y` it would
 * hand the exporter `Y;F` and pass without the exporter sorting anything.
 */
test('flight exporter orders fares and subfleets by id, whatever order it is handed them', function (): void {
    $fareSvc = app(FareService::class);

    [$airline, $subfleet] = insertFlightsScaffoldData();
    $subfleet2 = Subfleet::factory()->create(['type' => 'B74X']);

    $fareY = Fare::where('code', 'Y')->first();
    $fareF = Fare::where('code', 'F')->first();
    expect($fareF->id)->toBeGreaterThan($fareY->id)
        ->and($subfleet2->id)->toBeGreaterThan($subfleet->id);

    $flight = Flight::factory()->create(['airline_id' => $airline->id]);
    $fareSvc->setForFlight($flight, $fareY);
    $fareSvc->setForFlight($flight, $fareF);
    $flight->subfleets()->syncWithoutDetaching([$subfleet->id, $subfleet2->id]);

    $flight = $flight->fresh();
    $flight->setRelation('fares', $flight->fares->sortByDesc('id')->values());
    $flight->setRelation('subfleets', $flight->subfleets->sortByDesc('id')->values());

    $exported = new FlightExporter()->export($flight);

    expect($exported['fares'])->toEqual('Y;F')
        ->and($exported['subfleets'])->toEqual($subfleet->type.';B74X');
});

test('flight exporter', function (): void {
    $fareSvc = app(FareService::class);

    [$airline, $subfleet] = insertFlightsScaffoldData();
    $subfleet2 = Subfleet::factory()->create(['type' => 'B74X']);

    $fareY = Fare::where('code', 'Y')->first();
    $fareF = Fare::where('code', 'F')->first();

    $flight = Flight::factory()->create([
        'airline_id'  => $airline->id,
        'flight_type' => 'J',
        'days'        => Days::getDaysMask([
            Days::TUESDAY,
            Days::SUNDAY,
        ]),
    ]);

    $flight->subfleets()->syncWithoutDetaching([$subfleet->id, $subfleet2->id]);

    //
    $fareSvc->setForFlight($flight, $fareY, ['capacity' => '100']);
    $fareSvc->setForFlight($flight, $fareF);

    // Add some custom fields
    FlightFieldValue::create([
        'flight_id' => $flight->id,
        'name'      => 'Departure Gate',
        'value'     => '4',
    ]);

    FlightFieldValue::create([
        'flight_id' => $flight->id,
        'name'      => 'Arrival Gate',
        'value'     => 'C41',
    ]);

    // Test the conversion
    $exporter = new FlightExporter();
    $exported = $exporter->export($flight);

    expect($exported['days'])->toEqual('27')
        ->and($exported['airline'])->toEqual('VMS')
        ->and($exported['flight_time'])->toEqual($flight->flight_time)
        ->and(FlightType::from($exported['flight_type']))->toEqual(FlightType::SCHED_PAX)
        ->and($exported['subfleets'])->toEqual('A32X;B74X')
        ->and($exported['fares'])->toEqual('Y?capacity=100;F')
        ->and($exported['fields'])->toEqual('Departure Gate=4;Arrival Gate=C41');

    $importer = app(ImportService::class);
    $exporter = app(ExportService::class);
    $file = $exporter->exportFlights(collect([$flight]));
    $status = $importer->importFlights($file, delete_previous: '');
    expect($status['success'])->toHaveCount(1)
        ->and($status['errors'])->toHaveCount(0);
});

test('invalid file import', function (): void {
    // $this->expectException(ValidationException::class);
    $file_path = base_path('tests/data/aircraft.csv');
    $importer = app(ImportService::class);
    $status = $importer->importAirports($file_path, delete_previous: false);
    expect($status['errors'])->toHaveCount(2);
});

test('empty cols', function (): void {
    $file_path = base_path('tests/data/expenses_empty_rows.csv');
    $importer = app(ImportService::class);
    $status = $importer->importExpenses($file_path, delete_previous: false);
    expect($status['success'])->toHaveCount(8)
        ->and($status['errors'])->toHaveCount(0);
});

test('expense exporter', function (): void {
    $expense = Expense::factory([
        'airline_id' => Airline::factory()->create()->id,
    ])->create();

    $exporter = new ExpenseExporter();
    $exported = $exporter->export($expense);

    expect($exported['airline'])->toEqual($expense->airline->icao)
        ->and($exported['name'])->toEqual($expense->name)
        ->and($exported['amount'])->toEqual($expense->amount)
        ->and(ExpenseType::from($exported['type']))->toEqual($expense->type);

    $importer = app(ImportService::class);
    $exporter = app(ExportService::class);
    $file = $exporter->exportExpenses(collect([$expense]));
    $status = $importer->importExpenses($file, delete_previous: false);

    expect($status['success'])->toHaveCount(1)
        ->and($status['errors'])->toHaveCount(0);
});

test('expense importer', function (): void {
    $airline = Airline::firstWhere(['icao' => 'VMS']) ?? Airline::factory()->create(['icao' => 'VMS']);
    $subfleet = Subfleet::factory()->create(['type' => '744-3X-RB211']);
    $aircraft = Aircraft::factory()->create([
        'subfleet_id'  => $subfleet->id,
        'registration' => '001Z',
    ]);

    $importer = app(ImportService::class);
    $file_path = base_path('tests/data/expenses.csv');
    $status = $importer->importExpenses($file_path, delete_previous: false);

    expect($status['success'])->toHaveCount(8)
        ->and($status['errors'])->toHaveCount(0);

    $expenses = Expense::with('ref_model')->get();

    $on_airline = $expenses->firstWhere('name', 'Per-Flight (multiplier, on airline)');
    expect($on_airline->amount)->toEqual(200)
        ->and($on_airline->airline_id)->toEqual($airline->id);

    $pf = $expenses->firstWhere('name', 'Per-Flight (no muliplier)');
    expect($pf->amount)->toEqual(100)
        ->and($pf->type)->toEqual(ExpenseType::FLIGHT);

    $catering = $expenses->firstWhere('name', 'Catering Staff');
    expect($catering->amount)->toEqual(1000)
        ->and($catering->type)->toEqual(ExpenseType::DAILY)
        ->and($catering->ref_model)->toBeInstanceOf(Subfleet::class)
        ->and($catering->ref_model->id)->toEqual($subfleet->id)
        ->and($catering->ref_model_id)->toEqual($subfleet->id);

    $mnt = $expenses->firstWhere('name', 'Maintenance');
    expect($mnt->ref_model)->toBeInstanceOf(Aircraft::class)
        ->and($mnt->ref_model_id)->toEqual($aircraft->id)
        ->and($mnt->ref_model->id)->toEqual($aircraft->id);
});

test('fare importer', function (): void {
    $file_path = base_path('tests/data/fares.csv');
    $importer = app(ImportService::class);
    $status = $importer->importFares($file_path, delete_previous: false);

    expect($status['success'])->toHaveCount(4)
        ->and($status['errors'])->toHaveCount(0);

    $fares = Fare::all();

    $y_class = $fares->firstWhere('code', 'Y');
    expect($y_class->name)->toEqual('Economy')
        ->and($y_class->type)->toEqual(FareType::PASSENGER)
        ->and($y_class->price)->toEqual(100)
        ->and($y_class->cost)->toEqual(0)
        ->and($y_class->capacity)->toEqual(200)
        ->and($y_class->active)->toBeTrue()
        ->and($y_class->notes)->toEqual('This is the economy class');

    $b_class = $fares->firstWhere('code', 'B');
    expect($b_class->name)->toEqual('Business')
        ->and($b_class->type)->toEqual(FareType::PASSENGER)
        ->and($b_class->price)->toEqual(500)
        ->and($b_class->cost)->toEqual(250)
        ->and($b_class->capacity)->toEqual(10)
        ->and($b_class->notes)->toEqual('This is business class')
        ->and($b_class->active)->toBeFalse();

    $f_class = $fares->firstWhere('code', 'F');
    expect($f_class->name)->toEqual('First-Class')
        ->and($f_class->type)->toEqual(FareType::PASSENGER)
        ->and($f_class->price)->toEqual(800)
        ->and($f_class->cost)->toEqual(350)
        ->and($f_class->capacity)->toEqual(5)
        ->and($f_class->notes)->toEqual('')
        ->and($f_class->active)->toBeTrue();

    $cargo = $fares->firstWhere('code', 'C');
    expect($cargo->name)->toEqual('Cargo')
        ->and($cargo->type)->toEqual(FareType::CARGO)
        ->and($cargo->price)->toEqual(20)
        ->and($cargo->cost)->toEqual(0)
        ->and($cargo->capacity)->toEqual(10)
        ->and($cargo->notes)->toEqual('')
        ->and($cargo->active)->toBeTrue();
});

test('flight importer', function (): void {
    [$airline, $subfleet] = insertFlightsScaffoldData();

    $importer = app(ImportService::class);

    $file_path = base_path('tests/data/flights.csv');
    $status = $importer->importFlights($file_path);

    expect($status['success'])->toHaveCount(3)
        ->and($status['errors'])->toHaveCount(1);

    // See if it imported
    /** @var Flight $flight */
    $flight = Flight::where([
        'airline_id'    => $airline->id,
        'flight_number' => '1972',
    ])->first();

    expect($flight)->not->toBeNull()
        ->and($flight->dpt_airport_id)->toEqual('KAUS')
        ->and($flight->arr_airport_id)->toEqual('KJFK')
        ->and($flight->departure_time->format('Hi'))->toEqual('0810')
        ->and($flight->arrival_time->format('Hi'))->toEqual('1235')
        ->and($flight->level)->toEqual('350')
        ->and($flight->distance->internal())->toEqual(1477)
        ->and($flight->flight_time)->toEqual('207')
        ->and($flight->flight_type)->toEqual(FlightType::SCHED_PAX)
        ->and($flight->route)->toEqual('ILEXY2 ZENZI LFK ELD J29 MEM Q29 JHW J70 STENT J70 MAGIO J70 LVZ LENDY6')
        ->and($flight->notes)->toEqual('Just a flight')
        ->and($flight->enabled)->toBeTrue()
        ->and($flight->on_day(Days::MONDAY))->toBeTrue()
        ->and($flight->on_day(Days::FRIDAY))->toBeTrue()
        ->and($flight->on_day(Days::TUESDAY))->toBeFalse();

    // Check the custom fields entered
    $fields = FlightFieldValue::where([
        'flight_id' => $flight->id,
    ])->get();

    expect($fields)->toHaveCount(2);
    $dep_gate = $fields->firstWhere('name', 'Departure Gate');
    expect($dep_gate['value'])->toEqual('4');

    $dep_gate = $fields->firstWhere('name', 'Arrival Gate');
    expect($dep_gate['value'])->toEqual('C41');

    // Check the fare class
    $fares = app(FareService::class)->getFareWithOverrides(null, $flight->fares);
    expect($fares)->toHaveCount(3);

    $first = $fares->firstWhere('code', 'Y');
    expect($first->price)->toEqual(300)
        ->and($first->cost)->toEqual(100)
        ->and($first->capacity)->toEqual(130);

    $first = $fares->firstWhere('code', 'F');
    expect($first->price)->toEqual(600)
        ->and($first->cost)->toEqual(400)
        ->and($first->capacity)->toEqual(10);

    // Check the subfleets
    $subfleets = $flight->subfleets;
    expect($subfleets)->toHaveCount(1)
        ->and($subfleets[0]->name)->not->toEqual('A32X');

    $flight = Flight::where([
        'airline_id'    => $airline->id,
        'flight_number' => '999',
    ])->first();
    $subfleets = $flight->subfleets;
    expect($subfleets)->toHaveCount(2)
        ->and($subfleets->contains(fn ($subfleet): bool => $subfleet->type === 'B737' && $subfleet->name === 'B737'))->toBeTrue();
});

test('flight importer empty custom fields', function (): void {
    [$airline, $subfleet] = insertFlightsScaffoldData();

    $importer = app(ImportService::class);
    $file_path = base_path('tests/data/flights_empty_fields.csv');
    $status = $importer->importFlights($file_path);

    expect($status['success'])->toHaveCount(1)
        ->and($status['errors'])->toHaveCount(0);

    // See if it imported
    $flight = Flight::where([
        'airline_id'    => $airline->id,
        'flight_number' => '1972',
    ])->first();

    expect($flight)->not->toBeNull();

    // Check the custom fields entered
    $fields = FlightFieldValue::where([
        'flight_id' => $flight->id,
    ])->get();

    expect($fields)->toHaveCount(0);
});

test('flight importer core', function (): void {
    [$airline, $subfleet] = insertFlightsScaffoldData();

    $importer = app(ImportService::class);
    $file_path = base_path('tests/data/flights.csv');
    $status = $importer->importFlights($file_path, 'core');

    expect($status['success'])->toHaveCount(3)
        ->and($status['errors'])->toHaveCount(1);

    // Additional assertions for "core" argument can be added here
});

test('flight importer all', function (): void {
    [$airline, $subfleet] = insertFlightsScaffoldData();

    $importer = app(ImportService::class);
    $file_path = base_path('tests/data/flights.csv');
    $status = $importer->importFlights($file_path, 'all');

    expect($status['success'])->toHaveCount(3)
        ->and($status['errors'])->toHaveCount(1);

    // Additional assertions for "all" argument can be added here
});

test('aircraft importer', function (): void {
    Airline::factory()->create();

    $importer = app(ImportService::class);
    // $subfleet = \App\Models\Subfleet::factory()->create(['type' => 'A32X']);
    $file_path = base_path('tests/data/aircraft.csv');
    $status = $importer->importAircraft($file_path, delete_previous: false);

    expect($status['success'])->toHaveCount(1)
        ->and($status['errors'])->toHaveCount(1);

    // See if it imported
    $aircraft = Aircraft::where([
        'registration' => 'N309US',
    ])->first();

    expect($aircraft)->not->toBeNull()
        ->and($aircraft->hex_code)->not->toBeNull()
        ->and($aircraft->subfleet)->not->toBeNull()
        ->and($aircraft->subfleet->airline)->not->toBeNull()
        ->and($aircraft->subfleet->type)->toEqual('A32X')
        ->and($aircraft->name)->toEqual('A320-211')
        ->and($aircraft->registration)->toEqual('N309US')
        ->and($aircraft->fin)->toEqual('780DH')
        ->and($aircraft->zfw->local(0))->toEqual(71500.0)
        ->and($aircraft->status)->toEqual(AircraftStatus::ACTIVE);

    // Now try importing the updated file, the status for the aircraft should change
    // to being stored
    $file_path = base_path('tests/data/aircraft-update.csv');
    $status = $importer->importAircraft($file_path, delete_previous: false);
    expect($status['success'])->toHaveCount(1);

    $aircraft = Aircraft::where([
        'registration' => 'N309US',
    ])->first();

    expect($aircraft->status)->toEqual(AircraftStatus::STORED);
});

test('airport importer', function (): void {
    $importer = app(ImportService::class);
    $file_path = base_path('tests/data/airports.csv');
    $status = $importer->importAirports($file_path, delete_previous: false);

    expect($status['success'])->toHaveCount(2)
        ->and($status['errors'])->toHaveCount(1);

    // See if it imported
    $airport = Airport::where([
        'id' => 'KAUS',
    ])->first();

    expect($airport)->not->toBeNull()
        ->and($airport->id)->toEqual('KAUS')
        ->and($airport->iata)->toEqual('AUS')
        ->and($airport->icao)->toEqual('KAUS')
        ->and($airport->name)->toEqual('Austin-Bergstrom')
        ->and($airport->location)->toEqual('Austin')
        ->and($airport->region)->toEqual('Texas')
        ->and($airport->country)->toEqual('US')
        ->and($airport->timezone)->toEqual('America/Chicago')
        ->and($airport->hub)->toBeTrue()
        ->and($airport->lat)->toEqualWithDelta(30.1945, 0.001)
        ->and($airport->lon)->toEqualWithDelta(-97.6699, 0.001)
        ->and($airport->ground_handling_cost)->toEqual(0.0)
        ->and($airport->fuel_jeta_cost)->toEqual(setting('airports.default_jet_a_fuel_cost'))
        ->and($airport->notes)->toEqual('Test Note');

    // See if it imported
    $airport = Airport::where([
        'id' => 'KSFO',
    ])->first();

    expect($airport)->not->toBeNull()
        ->and($airport->hub)->toBeTrue()
        ->and($airport->fuel_jeta_cost)->toEqual(0.9)
        ->and($airport->ground_handling_cost)->toEqual(setting('airports.default_ground_handling_cost'));
});

test('airport importer invalid inputs', function (): void {
    $importer = app(ImportService::class);
    $file_path = base_path('tests/data/airports_errors.csv');
    $status = $importer->importAirports($file_path, delete_previous: false);

    expect($status['success'])->toHaveCount(5)
        ->and($status['errors'])->toHaveCount(1);

    // See if it imported
    $airport = Airport::where([
        'id' => 'CYAV',
    ])->first();

    expect($airport)->not->toBeNull()
        ->and($airport->id)->toEqual('CYAV')
        ->and($airport->iata)->toEqual('')
        ->and($airport->timezone)->toEqual('America/Winnipeg')
        ->and($airport->hub)->toBeFalse()
        ->and($airport->lat)->toEqualWithDelta(50.0564, 0.001)
        ->and($airport->lon)->toEqualWithDelta(-97.03250, 0.001);
});

test('subfleet importer', function (): void {
    $fare_economy = Fare::factory()->create(['code' => 'Y', 'capacity' => 150]);
    $fare_business = Fare::factory()->create(['code' => 'B', 'capacity' => 20]);
    $rank_cpt = Rank::factory()->create(['id' => 99, 'name' => 'cpt']);
    $rank_fo = Rank::factory()->create(['id' => 100, 'name' => 'fo']);
    $typerating_a = Typerating::forceCreate(['id' => 1, 'name' => 'A320 Family', 'type' => 'A320']);
    $typerating_b = Typerating::forceCreate(['id' => 2, 'name' => 'B747 Family', 'type' => 'B747']);
    $airline = Airline::firstWhere(['icao' => 'VMS']) ?? Airline::factory()->create(['icao' => 'VMS']);

    $importer = app(ImportService::class);
    $file_path = base_path('tests/data/subfleets.csv');
    $status = $importer->importSubfleets($file_path, delete_previous: false);

    expect($status['success'])->toHaveCount(1)
        ->and($status['errors'])->toHaveCount(1);

    // See if it imported
    $subfleet = Subfleet::where([
        'type' => 'A32X',
    ])->first();

    expect($subfleet)->not->toBeNull()
        ->and($subfleet->airline_id)->toEqual($airline->id)
        ->and($subfleet->type)->toEqual('A32X')
        ->and($subfleet->name)->toEqual('Airbus A320');

    // get the fares and check the pivot tables and the main tables
    $fares = $subfleet->fares()->get();

    $eco = $fares->firstWhere('code', 'Y');
    expect($eco->pivot->price)->toEqual(null)
        ->and($eco->pivot->capacity)->toEqual(null)
        ->and($eco->pivot->cost)->toEqual(null)
        ->and($eco->price)->toEqual($fare_economy->price)
        ->and($eco->capacity)->toEqual($fare_economy->capacity)
        ->and($eco->cost)->toEqual($fare_economy->cost);

    $busi = $fares->firstWhere('code', 'B');
    expect($busi->price)->toEqual($fare_business->price)
        ->and($busi->capacity)->toEqual($fare_business->capacity)
        ->and($busi->cost)->toEqual($fare_business->cost)
        ->and($busi->pivot->price)->toEqual('500%')
        ->and($busi->pivot->capacity)->toEqual(100)
        ->and($busi->pivot->cost)->toEqual(null);

    // get the ranks and check the pivot tables and the main tables
    $ranks = $subfleet->ranks()->get();
    $cpt = $ranks->firstWhere('name', 'cpt');
    // Only the pivot carries acars_pay/manual_pay. Rank itself has no such
    // columns (it has acars_base_pay_rate/manual_base_pay_rate), so the
    // previous $cpt->acars_pay vs $rank_cpt->acars_pay assertions compared
    // null to null and proved nothing.
    expect($cpt->pivot->acars_pay)->toEqual(null)
        ->and($cpt->pivot->manual_pay)->toEqual(null);

    $fo = $ranks->firstWhere('name', 'fo');
    expect($fo->pivot->acars_pay)->toEqual(200)
        ->and($fo->pivot->manual_pay)->toEqual(100);

    // get the type ratings and check the pivot associations
    $type_ratings = $subfleet->typeratings()->get();
    expect($type_ratings)->toHaveCount(2)
        ->and($type_ratings->pluck('id')->all())->toEqualCanonicalizing([$typerating_a->id, $typerating_b->id]);
});

test('subfleet importer delete previous clears every pivot', function (): void {
    Fare::factory()->create(['code' => 'Y', 'capacity' => 150]);
    Fare::factory()->create(['code' => 'B', 'capacity' => 20]);
    $rank_cpt = Rank::factory()->create(['id' => 99, 'name' => 'cpt']);
    Rank::factory()->create(['id' => 100, 'name' => 'fo']);
    $typerating_a = Typerating::forceCreate(['id' => 1, 'name' => 'A320 Family', 'type' => 'A320']);
    Typerating::forceCreate(['id' => 2, 'name' => 'B747 Family', 'type' => 'B747']);
    $airline = Airline::firstWhere(['icao' => 'VMS']) ?? Airline::factory()->create(['icao' => 'VMS']);

    // Pre-existing state on every foreign key that now points at `subfleets`.
    // MySQL refuses to TRUNCATE a referenced table whether or not the child
    // holds rows, so the wiring below is what the import has to survive.
    $pinned = Subfleet::factory()->create(['airline_id' => $airline->id, 'type' => 'OLD1']);
    $bundled = Subfleet::factory()->create(['airline_id' => $airline->id, 'type' => 'OLD2']);

    $flight = Flight::factory()->create(['airline_id' => $airline->id]);
    $flight->subfleets()->syncWithoutDetaching([$pinned->id]);

    $bundle = FlightBundle::factory()->create();
    $bundle->subfleets()->attach([$pinned->id, $bundled->id]);

    $pinned->ranks()->attach($rank_cpt->id);
    $pinned->typeratings()->attach($typerating_a->id);

    $importer = app(ImportService::class);
    $file_path = base_path('tests/data/subfleets.csv');
    $status = $importer->importSubfleets($file_path, delete_previous: true);

    expect($status['success'])->toHaveCount(1)
        ->and($status['errors'])->toHaveCount(1);

    // Identity has to come from the type, not the id: TRUNCATE resets the
    // auto-increment, so the subfleet imported from the CSV is handed the id
    // the pinned one used to hold. Asserting on ids here would be asserting
    // that the new row does not exist.
    expect(DB::table('subfleets')->whereIn('type', ['OLD1', 'OLD2'])->count())->toEqual(0)
        ->and(Subfleet::where('type', 'A32X')->first())->not->toBeNull();

    // The pivots the stale subfleets sat on are cleared outright -- nothing in
    // the import re-attaches a flight or a bundle.
    expect(DB::table('flight_subfleet')->count())->toEqual(0)
        ->and(DB::table('bundle_subfleet')->count())->toEqual(0);

    // The invariant the foreign keys exist to hold: no pivot row may name a
    // subfleet that is not there. Ranks and type ratings are excluded from the
    // emptiness check above because the importer legitimately re-attaches them.
    foreach (['flight_subfleet', 'bundle_subfleet', 'subfleet_rank', 'typerating_subfleet'] as $pivot) {
        expect(
            DB::table($pivot)->whereNotIn('subfleet_id', DB::table('subfleets')->select('id'))->count()
        )->toEqual(0, $pivot.' kept a row naming a subfleet that no longer exists');
    }

    // Clearing the parent without its children would leave pivot rows naming a
    // subfleet that no longer exists -- exactly what the foreign keys forbid.
    $orphaned_pins = DB::table('flight_subfleet')
        ->whereNotIn('subfleet_id', DB::table('subfleets')->select('id'))
        ->count();

    $orphaned_defaults = DB::table('bundle_subfleet')
        ->whereNotIn('subfleet_id', DB::table('subfleets')->select('id'))
        ->count();

    expect($orphaned_pins)->toEqual(0)
        ->and($orphaned_defaults)->toEqual(0);
});

test('subfleet exporter round-trips type ratings', function (): void {
    Fare::factory()->create(['code' => 'Y']);
    $airline = Airline::firstWhere(['icao' => 'VMS']) ?? Airline::factory()->create(['icao' => 'VMS']);

    $typerating = Typerating::forceCreate(['id' => 1, 'name' => 'A320 Family', 'type' => 'A320']);

    $with_ratings = Subfleet::factory()->create(['airline_id' => $airline->id, 'type' => 'A32X']);
    $with_ratings->typeratings()->sync([$typerating->id]);

    $without_ratings = Subfleet::factory()->create(['airline_id' => $airline->id, 'type' => 'B738']);

    $exporter = app(ExportService::class);
    $importer = app(ImportService::class);

    // Export produces the type ratings for the associated subfleet and an empty cell for the other
    $exported = new SubfleetExporter()->export($with_ratings);
    expect($exported)->toHaveKey('type_ratings')
        ->and($exported['type_ratings'])->toEqual((string) $typerating->id);

    $exported_empty = new SubfleetExporter()->export($without_ratings);
    expect($exported_empty['type_ratings'])->toEqual('');

    // Round-trip: export both, then re-import and confirm associations are preserved
    $file = $exporter->exportSubfleets(collect([$with_ratings, $without_ratings]));
    $status = $importer->importSubfleets($file, delete_previous: false);

    expect($status['success'])->toHaveCount(2)
        ->and($status['errors'])->toHaveCount(0);

    $reimported = Subfleet::where('type', 'A32X')->first();
    expect($reimported->typeratings()->pluck('id')->all())->toEqual([$typerating->id]);

    $reimported_empty = Subfleet::where('type', 'B738')->first();
    expect($reimported_empty->typeratings()->get())->toHaveCount(0);
});

test('subfleet importer creates missing type ratings', function (): void {
    Fare::factory()->create(['code' => 'Y']);
    $airline = Airline::firstWhere(['icao' => 'VMS']) ?? Airline::factory()->create(['icao' => 'VMS']);
    $subfleet = Subfleet::factory()->create(['airline_id' => $airline->id, 'type' => 'A32X']);

    $importer = new SubfleetImporter();
    $importer->import([
        'airline'      => $airline->icao,
        'type'         => 'A32X',
        'name'         => 'Airbus A320',
        'fuel_type'    => null,
        'type_ratings' => '4242',
    ], 0);

    $typerating = Typerating::find(4242);
    expect($typerating)->not->toBeNull();

    $subfleet->refresh();
    expect($subfleet->typeratings()->pluck('id')->all())->toEqual([4242]);
});

test('airport special chars importer', function (): void {
    $importer = app(ImportService::class);
    $file_path = base_path('tests/data/airports_special_chars.csv');
    $status = $importer->importAirports($file_path, delete_previous: false);

    // See if it imported
    $airport = Airport::where([
        'id' => 'LEMD',
    ])->first();

    expect($airport)->not->toBeNull()
        ->and($airport->name)->toEqual('Adolfo Suárez Madrid–Barajas Airport');
});

/**
 * The importer supplies the airport id itself, from the ICAO column, so it has
 * to normalize the case on its own now that the `icao` mutator no longer
 * rewrites the id. Without it a lower-case row imports under a lower-case id,
 * which on a case-sensitive database is a second airport rather than the one
 * already there.
 */
test('airport importer upper-cases the id of a lower-case icao row', function (): void {
    $path = tempnam(sys_get_temp_dir(), 'airports').'.csv';
    file_put_contents($path, <<<'CSV'
        icao,iata,name,location,region,country,timezone,hub,lat,lon,elevation,ground_handling_cost,fuel_100ll_cost,fuel_jeta_cost,fuel_mogas_cost,notes
        kaus,aus,Austin-Bergstrom,"Austin","Texas",US,America/Chicago,1,30.1945,-97.6699,148,0,,,,
        CSV);

    $status = app(ImportService::class)->importAirports($path, delete_previous: false);
    unlink($path);

    // The stored id is read back rather than looked up: mysql's default
    // `utf8mb4_unicode_ci` would match a lower-case row for `find('KAUS')`
    // on its own, so only the value itself tells us the case was normalized.
    $airport = Airport::find('KAUS');

    expect($status['errors'])->toHaveCount(0)
        ->and($airport)->not->toBeNull()
        ->and($airport->id)->toBe('KAUS')
        ->and($airport->icao)->toBe('KAUS');
});

/**
 * The flight exporter writes `dpt_airport_id` out verbatim, so the importer
 * has to read it back the same way. It used to upper-case the column, which
 * was invisible while an airport id was its ICAO and rewrites a generated one.
 */
test('flight importer keeps the case of a mixed-case airport id', function (): void {
    insertFlightsScaffoldData();

    Airport::factory()->create(['id' => 'dRFXpqlxMeoq', 'icao' => 'KORD']);
    Airport::factory()->create(['id' => 'Wm4kZ2tQ8bYn', 'icao' => 'KAUS']);

    $path = tempnam(sys_get_temp_dir(), 'flights').'.csv';
    file_put_contents($path, <<<'CSV'
        airline,flight_number,route_code,callsign,route_leg,dpt_airport,arr_airport,alt_airport,days,dpt_time,arr_time,level,distance,flight_time,flight_type,load_factor,load_factor_variance,pilot_pay,route,notes,start_date,end_date,active,subfleets,fares,fields,event_id,user_id
        VMS,2200,,,,dRFXpqlxMeoq,Wm4kZ2tQ8bYn,,,0800 CST,1100 CST,350,500,180,J,,,,,,,,1,A32X,,,,
        CSV);

    $status = app(ImportService::class)->importFlights($path);
    unlink($path);

    $flight = Flight::where('flight_number', 2200)->first();

    // Read off the stored row rather than through the relation: mysql's
    // `utf8mb4_unicode_ci` would resolve an upper-cased id back to the same
    // airport, so only the value itself shows the case survived.
    expect($status['errors'])->toHaveCount(0)
        ->and($flight)->not->toBeNull()
        ->and($flight->dpt_airport_id)->toBe('dRFXpqlxMeoq')
        ->and($flight->arr_airport_id)->toBe('Wm4kZ2tQ8bYn')
        ->and(Airport::count())->toBe(2);
});

/**
 * A row naming an airport that cannot be resolved has to fail, not import.
 * There is no foreign key on the airport columns and they now hold 16
 * characters, so an unresolved id saves clean and leaves the flight pointing
 * at an airport that does not exist. `distance` is supplied on purpose: it is
 * what skips the distance calculation that would otherwise have failed first.
 */
test('flight importer fails a row whose airport cannot be resolved', function (): void {
    insertFlightsScaffoldData();

    expect(setting('general.auto_airport_lookup'))->toBeFalsy();

    $path = tempnam(sys_get_temp_dir(), 'flights').'.csv';
    file_put_contents($path, <<<'CSV'
        airline,flight_number,route_code,callsign,route_leg,dpt_airport,arr_airport,alt_airport,days,dpt_time,arr_time,level,distance,flight_time,flight_type,load_factor,load_factor_variance,pilot_pay,route,notes,start_date,end_date,active,subfleets,fares,fields,event_id,user_id
        VMS,2201,,,,V1a2B3c4D5e6F7g8,Wm4kZ2tQ8bYn,,,0800 CST,1100 CST,350,500,180,J,,,,,,,,1,A32X,,,,
        CSV);

    $status = app(ImportService::class)->importFlights($path);
    unlink($path);

    expect($status['errors'])->toHaveCount(1)
        ->and(Flight::where('flight_number', 2201)->exists())->toBeFalse();
});
