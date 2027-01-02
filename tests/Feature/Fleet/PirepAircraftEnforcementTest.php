<?php

declare(strict_types=1);

use App\Enums\AcarsType;
use App\Enums\PirepState;
use App\Features\Pireps\Actions\PirepFilingDenied;
use App\Features\Pireps\Actions\SaveManualPirep;
use App\Features\Pireps\Livewire\PirepForm;
use App\Models\Acars;
use App\Models\Aircraft;
use App\Models\Bid;
use App\Models\Flight;
use App\Models\Pirep;
use App\Models\Subfleet;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;

require_once __DIR__.'/../Airside/Support.php';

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

it('rejects an aircraft of a deleted subfleet on a flight without a list', function (): void {
    updateSetting('operations.only_company_aircraft', false);
    $this->flight->subfleets()->detach();
    $this->unlisted->subfleet->delete();

    assertNotOnFlight(prefileOnFlight(['aircraft_id' => $this->unlisted->id]));
    prefiledPirep();
});

it('ignores PIREPs without a flight', function (): void {
    $pirep = prefiledPirep(['flight_id' => null]);

    filePirep($pirep, ['aircraft_id' => $this->unlisted->id])->assertOk();

    expect($pirep->refresh()->aircraft_id)->toBe($this->unlisted->id);
});

/**
 * A PIREP prefiled with the listed aircraft, in the given state.
 */
function startedPirep(PirepState $state): Pirep
{
    $pirep = prefiledPirep();
    $pirep->state = $state;
    $pirep->save();

    return $pirep;
}

/**
 * Drop the listed aircraft's subfleet from the flight.
 */
function changeTheList(): void
{
    test()->flight->subfleets()->sync([test()->unlisted->subfleet_id]);
}

it('submits a started PIREP from the web after the list changed', function (PirepState $state): void {
    $pirep = startedPirep($state);
    changeTheList();

    $this->actingAs($this->pilot)->post(route('frontend.pireps.submit', [$pirep->id]))
        ->assertSessionHasNoErrors();

    expect($pirep->refresh()->state)->not->toBe($state);
})->with([PirepState::IN_PROGRESS, PirepState::PAUSED]);

it('submits a started PIREP through the web form after the list changed', function (): void {
    $pirep = startedPirep(PirepState::IN_PROGRESS);
    changeTheList();

    app(SaveManualPirep::class)->update($pirep, manualInputOnFlight($this->listed), 'submit');

    expect($pirep->refresh()->state)->not->toBe(PirepState::IN_PROGRESS);
});

it('rejects a web save that puts a disallowed aircraft on a PIREP that is not a draft', function (PirepState $state): void {
    $pirep = startedPirep($state);

    expect(fn () => app(SaveManualPirep::class)->update($pirep, manualInputOnFlight($this->unlisted), 'save'))
        ->toThrow(PirepFilingDenied::class, NOT_ON_FLIGHT);

    $pirep->refresh();
    expect($pirep->aircraft_id)->toBe($this->listed->id)
        ->and($pirep->flight_number)->not->toBe('1234');
})->with([PirepState::IN_PROGRESS, PirepState::PAUSED, PirepState::PENDING]);

it('allows a web save of a draft with a disallowed aircraft', function (): void {
    $pirep = startedPirep(PirepState::DRAFT);

    app(SaveManualPirep::class)->update($pirep, manualInputOnFlight($this->unlisted), 'save');

    expect($pirep->refresh()->aircraft_id)->toBe($this->unlisted->id);
});

it('deletes a PIREP whatever aircraft the form holds', function (string $submit): void {
    $pirep = startedPirep(PirepState::PENDING);

    app(SaveManualPirep::class)->update($pirep, manualInputOnFlight($this->unlisted), $submit);

    expect(Pirep::find($pirep->id))->toBeNull();
})->with(['cancel', 'delete']);

it('shows the error when the web controller rejects a save', function (): void {
    $pirep = startedPirep(PirepState::PENDING);

    $this->actingAs($this->pilot)
        ->put(route('frontend.pireps.update', [$pirep->id]), [
            ...manualInputOnFlight($this->unlisted),
            'submit' => 'save',
        ])
        ->assertRedirect(route('frontend.pireps.show', [$pirep->id]));

    expect(session('flash_notification')->pluck('message')->all())->toContain(NOT_ON_FLIGHT)
        ->and($pirep->refresh()->aircraft_id)->toBe($this->listed->id);
});

it('shows the error when the web form rejects a save', function (): void {
    $pirep = startedPirep(PirepState::PENDING);
    useAirside();
    $this->withoutVite();
    $this->actingAs($this->pilot);

    Livewire::test(PirepForm::class, ['pirepId' => $pirep->id])
        ->set('form.flight_number', '1234')
        ->set('form.aircraft_id', (string) $this->unlisted->id)
        ->call('save')
        ->assertHasErrors('filing')
        ->assertSee(NOT_ON_FLIGHT);

    expect($pirep->refresh()->aircraft_id)->toBe($this->listed->id);
});

it('does not leave an unlisted aircraft on a PIREP filed with an unknown submit mode', function (): void {
    expect(fn () => app(SaveManualPirep::class)->create($this->pilot, manualInputOnFlight($this->unlisted), 'other'))
        ->toThrow(PirepFilingDenied::class, NOT_ON_FLIGHT)
        ->and(Pirep::count())->toBe(0);
});

it('rejects switching to a deleted aircraft', function (): void {
    $pirep = prefiledPirep();
    $deleted = Aircraft::factory()->create(['subfleet_id' => $this->listed->subfleet_id]);
    $deleted->delete();

    $this->post('/api/pireps/'.$pirep->id.'/update', ['aircraft_id' => $deleted->id])
        ->assertStatus(400)
        ->assertJson(['details' => NOT_ON_FLIGHT]);

    expect($pirep->refresh()->aircraft_id)->toBe($this->listed->id);
});

it('prefiles the same leg again after the list changed', function (): void {
    $pirep = prefiledPirep();
    changeTheList();

    expect(prefiledPirep()->id)->toBe($pirep->id);
});

it('checks another aircraft when the same leg is prefiled again', function (): void {
    $pirep = prefiledPirep();
    Acars::factory()->create(['pirep_id' => $pirep->id, 'type' => AcarsType::LOG]);

    assertNotOnFlight(prefileOnFlight(['aircraft_id' => $this->unlisted->id]));

    expect(Acars::where('pirep_id', $pirep->id)->where('type', AcarsType::LOG)->count())->toBe(1)
        ->and(Pirep::count())->toBe(1);
});
