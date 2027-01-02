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
use App\Filament\Resources\Subfleets\Pages\EditSubfleet;
use App\Filament\Resources\Subfleets\Pages\ListSubfleets;
use App\Filament\Resources\Subfleets\RelationManagers\AircraftRelationManager;
use App\Models\Aircraft;
use App\Models\Airline;
use App\Models\Airport;
use App\Models\Bid;
use App\Models\Expense;
use App\Models\Fare;
use App\Models\FleetGroup;
use App\Models\Flight;
use App\Models\FlightBundle;
use App\Models\Rank;
use App\Models\Subfleet;
use App\Models\Typerating;
use App\Models\User;
use App\Services\FareService;
use Database\Seeders\RolesPermissionsSeeder;
use Filament\Actions\Imports\Models\Import;
use Filament\Actions\Testing\TestAction;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Livewire\Livewire;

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
    foreach (['flight_fare', 'fleet_assignments', 'flight_field_values', 'subfleet_fare', 'subfleet_rank', 'typerating_subfleet', $table] as $wipe) {
        if ($wipe === $table || $wipe === 'fleet_assignments' || $model === Flight::class && str_starts_with($wipe, 'flight_') || $model === Subfleet::class && str_contains($wipe, 'subfleet_')) {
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

it('round-trips subfleets, aircraft and groups through CSV', function (): void {
    // Names that would break a plain list: a separator, quotes, a query string.
    $names = ['Long haul; winter', 'The "heavies"', 'Cargo? A=B&C', 'Plain'];
    $groups = collect($names)->map(fn (string $name): FleetGroup => FleetGroup::factory()->create(['name' => $name]));
    $flight = Flight::factory()->create();
    $flight->fleetGroups()->attach($groups->pluck('id'));
    $flight->subfleets()->attach(Subfleet::factory()->count(2)->create());
    $flight->assignedAircraft()->attach(Aircraft::factory()->count(2)->create());
    $orphan = Aircraft::factory()->create();
    $flight->assignedAircraft()->attach($orphan);
    $orphan->subfleet->delete();

    $entries = fn (): array => [
        $flight->subfleets()->pluck('subfleets.id')->sort()->values()->all(),
        $flight->assignedAircraft()->has('subfleet')->pluck('aircraft.id')->sort()->values()->all(),
        $flight->fleetGroups()->pluck('name')->sort()->values()->all(),
    ];
    $before = $entries();

    $export = fn (): string => exportCsv(FlightExporter::class, FlightExporter::modifyQuery(Flight::query())->get());
    $file = $export();
    $text = file_get_contents($file);
    expect($text)->not->toContain($orphan->registration);
    DB::table('fleet_assignments')->whereNotNull('flight_id')->delete();

    expect(importCsv(FlightImporter::class, $file)['errors'])->toBe([])
        ->and($entries())->toBe($before)
        ->and(file_get_contents($export()))->toBe($text)
        ->and(FleetGroup::count())->toBe(4);
});

/**
 * @return array{result: array{success: list<bool>, errors: array<int, ?string>}, body: string}
 */
function importFleet(string $columns, string $cells, array $options = []): array
{
    Airline::query()->firstWhere('icao', 'TST') ?? Airline::factory()->create(['icao' => 'TST']);
    $path = tempnam(sys_get_temp_dir(), 'flights');
    file_put_contents($path, "airline,flight_number,dpt_airport,arr_airport,flight_type,{$columns}\nTST,7,KAUS,KJFK,J,{$cells}\n");

    return [
        'result' => importCsv(FlightImporter::class, $path, $options),
        'body'   => FlightImporter::getCompletedNotificationBody(Import::query()->latest('id')->firstOrFail()),
    ];
}

it('still imports a file without the new columns', function (): void {
    ['result' => $result, 'body' => $body] = importFleet('subfleets', 'A320;B738');

    $flight = Flight::query()->where('flight_number', 7)->sole();
    expect($result['errors'])->toBe([])
        ->and($flight->subfleets()->pluck('type')->sort()->values()->all())->toBe(['A320', 'B738'])
        ->and($flight->fleetAssignments()->count())->toBe(2)
        ->and($body)->not->toContain('not found');
});

it('adds the aircraft and groups of a row to the list a flight already has', function (): void {
    $flight = Flight::factory()->create([
        'airline_id'    => Airline::factory()->create(['icao' => 'TST'])->id,
        'flight_number' => 7, 'dpt_airport_id' => 'KAUS', 'arr_airport_id' => 'KJFK',
    ]);
    $flight->subfleets()->attach(Subfleet::factory()->create());
    $aircraft = Aircraft::factory()->create(['registration' => 'N123AB']);
    $group = FleetGroup::factory()->create(['name' => 'Long Haul']);

    // Case and spaces do not matter, and a blank cell takes nothing away.
    expect(importFleet('aircraft,fleet_groups', 'n123ab , long  haul')['result']['errors'])->toBe([]);
    expect(importFleet('aircraft,fleet_groups', ',')['result']['errors'])->toBe([]);

    expect($flight->subfleets()->count())->toBe(1)
        ->and($flight->assignedAircraft()->pluck('aircraft.id')->all())->toBe([$aircraft->id])
        ->and($flight->fleetGroups()->pluck('fleet_groups.id')->all())->toBe([$group->id]);
});

it('reports and skips an unknown aircraft or group', function (): void {
    Log::spy();
    $aircraft = Aircraft::factory()->create(['registration' => 'N1']);
    // Exists, but no flight accepts it.
    Aircraft::factory()->create(['registration' => 'N-ORPHAN'])->subfleet->delete();

    ['result' => $result, 'body' => $body] = importFleet('aircraft,fleet_groups', 'N1;N404;N-ORPHAN,<b>Nope</b>');

    $flight = Flight::query()->where('flight_number', 7)->sole();
    expect($result)->toBe(['success' => [true], 'errors' => []])
        ->and($flight->fleetAssignments()->pluck('aircraft_id')->all())->toBe([$aircraft->id])
        ->and(Aircraft::query()->where('registration', 'N404')->exists())->toBeFalse()
        ->and(FleetGroup::count())->toBe(0)
        ->and($body)->toContain('N404, N-ORPHAN', '&lt;b&gt;Nope&lt;/b&gt;');

    Log::shouldHaveReceived('warning')->withArgs(fn (string $message): bool => str_contains($message, $flight->ident)
        && str_contains($message, 'N404')
        && str_contains($message, 'Nope'))->once();
});

it('shortens a long list of skipped names and marks the notification', function (): void {
    Aircraft::factory()->create(['registration' => 'N1']);
    $status = fn (): ?string => FlightImporter::modifyCompletedNotification(
        Notification::make()->success(),
        Import::query()->latest('id')->firstOrFail(),
    )->getStatus();

    importFleet('aircraft', 'N1');
    expect($status())->toBe('success');

    $body = importFleet('aircraft', 'N1;'.implode(';', array_map(fn (int $n): string => 'X'.$n, range(1, 12))))['body'];

    expect($status())->toBe('warning')
        ->and($body)->toContain('X10 and 2 more')
        ->and($body)->not->toContain('X11');
});

it('reports the skipped names of one import only', function (): void {
    Aircraft::factory()->create(['registration' => 'N1']);
    importFleet('aircraft', 'N1;N404');

    expect(importFleet('aircraft', 'N1')['body'])->not->toContain('N404');
});

it('fails the row before saving when nothing in its list resolves', function (string $columns, string $cells): void {
    ['result' => $result, 'body' => $body] = importFleet($columns, $cells);

    expect($result['success'])->toBe([])
        ->and($result['errors'])->toHaveCount(1)
        ->and($result['errors'][0])->toContain('N404')
        ->and($body)->not->toContain('N404')
        ->and(Flight::count())->toBe(0);
})->with([
    'aircraft'        => ['aircraft', 'N404'],
    'group'           => ['fleet_groups', 'N404'],
    'both'            => ['aircraft,fleet_groups', 'N404,Nope'],
    'blank subfleets' => ['subfleets,aircraft', '0;,N404'],
]);

dataset('empty groups', [
    'no members'      => [fn (): FleetGroup => FleetGroup::factory()->create(['name' => 'Hollow'])],
    'deleted members' => [function (): FleetGroup {
        $group = FleetGroup::factory()->create(['name' => 'Hollow']);
        $group->subfleets()->attach($subfleet = Subfleet::factory()->create());
        $group->aircraft()->attach($aircraft = Aircraft::factory()->create());
        $subfleet->delete();
        $aircraft->delete();

        return $group;
    }],
]);

it('fails a row that names something unknown beside an empty group', function (FleetGroup $group): void {
    ['result' => $result] = importFleet('aircraft,fleet_groups', 'N404,Hollow');

    expect($result['success'])->toBe([])
        ->and($result['errors'][0])->toContain('N404')
        ->and(Flight::count())->toBe(0);
})->with('empty groups');

it('imports a row that lists only an empty group and says the flight is open', function (FleetGroup $group): void {
    Log::spy();
    $notice = 'Some flights list only empty fleet groups';
    ['result' => $result, 'body' => $body] = importFleet('fleet_groups', 'Hollow');

    $flight = Flight::query()->sole();
    expect($result['errors'])->toBe([])
        ->and($flight->fleetGroups()->pluck('fleet_groups.id')->all())->toBe([$group->id])
        ->and($body)->toContain($notice, 'Hollow')
        ->and($body)->not->toContain('not found');
    Log::shouldHaveReceived('warning')->withArgs(fn (string $message): bool => str_contains($message, $flight->ident)
        && str_contains($message, 'Hollow'))->once();

    // A flight that already lists something usable is not open.
    $flight->subfleets()->attach(Subfleet::factory()->create());
    expect(importFleet('fleet_groups', 'Hollow')['body'])->not->toContain($notice);
})->with('empty groups');

it('matches a registration whatever its case, and an exact one first', function (): void {
    $mixed = Aircraft::factory()->create(['registration' => 'd-AbCd']);
    $upper = Aircraft::factory()->create(['registration' => 'N1']);
    $lower = Aircraft::factory()->create(['registration' => 'n1']);

    foreach (['D-ABCD' => [$mixed->id], 'N1' => [$upper->id], 'n1' => [$lower->id], 'N1;n1' => [$upper->id, $lower->id]] as $cell => $ids) {
        DB::table('fleet_assignments')->delete();
        expect(importFleet('aircraft', $cell)['result']['errors'])->toBe([])
            ->and(Flight::query()->sole()->assignedAircraft()->pluck('aircraft.id')->sort()->values()->all())->toBe($ids);
    }
})->skip(fn (): bool => in_array(DB::getDriverName(), ['mysql', 'mariadb'], true), 'N1 and n1 are the same registration there.');

it('exports a flight that lists an aircraft without a registration', function (): void {
    $flight = Flight::factory()->create();
    $flight->assignedAircraft()->attach([
        Aircraft::factory()->create(['registration' => null])->id,
        Aircraft::factory()->create(['registration' => 'N1'])->id,
    ]);

    $lines = array_map(fn (string $line): array => str_getcsv($line, escape: ''), file(exportCsv(FlightExporter::class, [$flight]), FILE_IGNORE_NEW_LINES));

    expect(array_combine($lines[0], $lines[1])['aircraft'])->toBe('N1');
});

it('imports a row whose subfleet resolves although its aircraft does not', function (): void {
    expect(importFleet('subfleets,aircraft', 'A320,N404')['result']['errors'])->toBe([])
        ->and(Flight::query()->sole()->subfleets()->pluck('type')->all())->toBe(['A320']);
});

it('warns that delete existing also clears the lists of flights', function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    $this->actingAs(createAdminUser());

    Livewire::test(ListSubfleets::class)
        ->mountAction('import')
        ->assertMountedActionModalSee('This also takes every subfleet off the lists of flights, bundles and fleet groups');

    Livewire::test(AircraftRelationManager::class, ['ownerRecord' => Subfleet::factory()->create(), 'pageClass' => EditSubfleet::class])
        ->mountAction(TestAction::make('import')->table())
        ->assertMountedActionModalSee('This also takes every aircraft off the lists of flights, bundles and fleet groups');
});
