<?php

declare(strict_types=1);

use App\Enums\PirepState;
use App\Features\Pireps\Actions\PirepFilingDenied;
use App\Features\Pireps\Actions\SaveManualPirep;
use App\Models\Aircraft;
use App\Models\Bid;
use App\Models\Flight;
use App\Models\Pirep;
use App\Models\Subfleet;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;

const NOT_ON_FLIGHT = 'This aircraft is not allowed on this flight';

beforeEach(function (): void {
    updateSetting('operations.restrict_aircraft_to_flight', true);

    $this->pilot = User::factory()->create();
    apiAs($this->pilot);

    $subfleet = Subfleet::factory()->create(['airline_id' => $this->pilot->airline_id]);
    $this->flight = Flight::factory()->create(['airline_id' => $this->pilot->airline_id]);
    $this->flight->subfleets()->attach($subfleet);

    $aircraft = fn (array $attrs): Aircraft => Aircraft::factory()->create([
        'airport_id' => $this->flight->dpt_airport_id,
        ...$attrs,
    ]);
    $this->listed = $aircraft(['subfleet_id' => $subfleet->id]);
    $this->unlisted = $aircraft([
        'subfleet_id' => Subfleet::factory()->create(['airline_id' => $this->pilot->airline_id])->id,
    ]);
});

/**
 * @param array<string, mixed> $attrs
 */
function prefileOnFlight(array $attrs = []): TestResponse
{
    $flight = test()->flight;

    return test()->post('/api/pireps/prefile', [
        'airline_id'     => $flight->airline_id,
        'aircraft_id'    => test()->listed->id,
        'flight_id'      => $flight->id,
        'flight_number'  => $flight->flight_number,
        'dpt_airport_id' => $flight->dpt_airport_id,
        'arr_airport_id' => $flight->arr_airport_id,
        'source_name'    => 'pest',
        ...$attrs,
    ]);
}

/**
 * @param array<string, mixed> $attrs
 */
function prefiledPirep(array $attrs = []): Pirep
{
    return Pirep::findOrFail(prefileOnFlight($attrs)->assertOk()->json('data.id'));
}

/**
 * @param array<string, mixed> $attrs
 */
function filePirep(Pirep $pirep, array $attrs = []): TestResponse
{
    return test()->post('/api/pireps/'.$pirep->id.'/file', [
        'flight_time' => 120,
        'fuel_used'   => 4000,
        'distance'    => 400,
        ...$attrs,
    ]);
}

function assertNotOnFlight(TestResponse $response): void
{
    $response->assertStatus(400)->assertJson([
        'type'        => config('phpvms.error_root').'/aircraft-not-on-flight',
        'details'     => NOT_ON_FLIGHT,
        'aircraft_id' => test()->unlisted->id,
    ]);
}

/**
 * @return array<string, mixed>
 */
function manualInputOnFlight(Aircraft $aircraft): array
{
    $flight = test()->flight;

    return [
        'airline_id'     => $flight->airline_id,
        'flight_id'      => $flight->id,
        'flight_number'  => '1234',
        'flight_type'    => 'J',
        'hours'          => 1,
        'minutes'        => 30,
        'level'          => 350,
        'dpt_airport_id' => $flight->dpt_airport_id,
        'arr_airport_id' => $flight->arr_airport_id,
        'aircraft_id'    => $aircraft->id,
        'block_fuel'     => 5000,
        'fuel_used'      => 4200,
    ];
}

it('accepts any aircraft when the setting is off', function (): void {
    updateSetting('operations.restrict_aircraft_to_flight', false);
    DB::enableQueryLog();

    $pirep = prefiledPirep(['aircraft_id' => $this->unlisted->id]);
    filePirep($pirep)->assertOk();

    expect(collect(DB::getQueryLog())->pluck('query')->filter(
        fn (string $query): bool => str_contains($query, 'fleet_assignments')
    ))->toBeEmpty();
});

it('rejects prefiling with an aircraft not on the list', function (): void {
    assertNotOnFlight(prefileOnFlight(['aircraft_id' => $this->unlisted->id]));

    expect(Pirep::count())->toBe(0);
});

it('rejects switching to one through the API update', function (): void {
    $pirep = prefiledPirep();

    assertNotOnFlight($this->post('/api/pireps/'.$pirep->id.'/update', [
        'aircraft_id' => $this->unlisted->id,
        'notes'       => 'rejected',
        'fields'      => ['Departure Gate' => 'A1'],
    ]));

    $pirep->refresh();
    expect($pirep->aircraft_id)->toBe($this->listed->id)
        ->and($pirep->notes)->toBeNull()
        ->and($pirep->fields->firstWhere('name', 'Departure Gate')?->value)->toBeNull();
});

it('rejects switching to one through the API file', function (): void {
    $pirep = prefiledPirep();

    assertNotOnFlight(filePirep($pirep, ['aircraft_id' => $this->unlisted->id]));

    $pirep->refresh();
    expect($pirep->state)->toBe(PirepState::IN_PROGRESS)
        ->and($pirep->aircraft_id)->toBe($this->listed->id)
        ->and($pirep->submitted_at)->toBeNull();
});

it('files with the original aircraft after a rejected switch', function (): void {
    $pirep = prefiledPirep();
    assertNotOnFlight(filePirep($pirep, ['aircraft_id' => $this->unlisted->id]));

    filePirep($pirep, ['aircraft_id' => $this->listed->id])->assertOk();

    expect($pirep->refresh()->state)->not->toBe(PirepState::IN_PROGRESS);
});

it('files when the list changed after prefile and the aircraft did not', function (): void {
    $pirep = prefiledPirep();
    $this->flight->subfleets()->sync([$this->unlisted->subfleet_id]);

    $this->post('/api/pireps/'.$pirep->id.'/update', [
        'aircraft_id' => $this->listed->id,
        'flight_id'   => $this->flight->id,
    ])->assertOk();
    filePirep($pirep)->assertOk();
});

it('rejects moving to a flight that does not accept the aircraft', function (): void {
    $pirep = prefiledPirep();
    $other = Flight::factory()->create(['airline_id' => $this->pilot->airline_id]);
    $other->subfleets()->attach($this->unlisted->subfleet_id);

    $this->post('/api/pireps/'.$pirep->id.'/update', ['flight_id' => $other->id])
        ->assertStatus(400)
        ->assertJson(['details' => NOT_ON_FLIGHT]);

    expect($pirep->refresh()->flight_id)->toBe($this->flight->id);
});

it('checks a new aircraft against the new flight', function (): void {
    $pirep = prefiledPirep();
    $other = Flight::factory()->create(['airline_id' => $this->pilot->airline_id]);
    $other->subfleets()->attach($this->unlisted->subfleet_id);

    $this->post('/api/pireps/'.$pirep->id.'/update', [
        'flight_id'   => $other->id,
        'aircraft_id' => $this->unlisted->id,
    ])->assertOk();

    expect($pirep->refresh()->aircraft_id)->toBe($this->unlisted->id);
});

it('still enforces the list of a deleted flight', function (): void {
    $pirep = prefiledPirep();
    $this->flight->delete();

    assertNotOnFlight(filePirep($pirep, ['aircraft_id' => $this->unlisted->id]));
});

it('rejects a manual submission but allows saving a draft', function (): void {
    $save = app(SaveManualPirep::class);
    $input = manualInputOnFlight($this->unlisted);

    expect(fn () => $save->create($this->pilot, $input, 'submit'))
        ->toThrow(PirepFilingDenied::class, NOT_ON_FLIGHT)
        ->and(Pirep::count())->toBe(0);

    $draft = $save->create($this->pilot, $input, 'save');
    expect($draft->state)->toBe(PirepState::DRAFT);

    expect(fn () => $save->update($draft, $input, 'submit'))
        ->toThrow(PirepFilingDenied::class, NOT_ON_FLIGHT)
        ->and($draft->refresh()->state)->toBe(PirepState::DRAFT);
});

it('checks the aircraft of a draft when the API files it', function (): void {
    $draft = app(SaveManualPirep::class)->create($this->pilot, manualInputOnFlight($this->unlisted), 'save');

    assertNotOnFlight(filePirep($draft));

    $draft->refresh();
    expect($draft->state)->toBe(PirepState::DRAFT)
        ->and($draft->aircraft_id)->toBe($this->unlisted->id)
        ->and($draft->flight_time)->toBe(90);

    $this->flight->subfleets()->attach($this->unlisted->subfleet_id);
    filePirep($draft)->assertOk();

    expect($draft->refresh()->state)->not->toBe(PirepState::DRAFT);
});

it('files a draft with any aircraft when the setting is off', function (): void {
    $draft = app(SaveManualPirep::class)->create($this->pilot, manualInputOnFlight($this->unlisted), 'save');
    updateSetting('operations.restrict_aircraft_to_flight', false);

    filePirep($draft)->assertOk();
});

it('accepts an aircraft the pilot already holds a bid with', function (): void {
    Bid::factory()->create([
        'user_id'     => $this->pilot->id,
        'flight_id'   => $this->flight->id,
        'aircraft_id' => $this->unlisted->id,
    ]);

    prefiledPirep(['aircraft_id' => $this->unlisted->id]);
});

it('ignores PIREPs without a flight', function (): void {
    $pirep = prefiledPirep(['flight_id' => null]);

    filePirep($pirep, ['aircraft_id' => $this->unlisted->id])->assertOk();

    expect($pirep->refresh()->aircraft_id)->toBe($this->unlisted->id);
});
