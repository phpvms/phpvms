<?php

declare(strict_types=1);

use App\Enums\AircraftStatus;
use App\Enums\PirepState;
use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\Pirep;
use App\Models\User;
use Illuminate\Testing\TestResponse;

function prefileAircraft(Aircraft $aircraft): TestResponse
{
    $user = User::factory()->create(['curr_airport_id' => $aircraft->airport_id]);
    apiAs($user);

    return test()->postJson('/api/pireps/prefile', [
        'airline_id'     => $user->airline_id,
        'aircraft_id'    => $aircraft->id,
        'flight_number'  => 100,
        'dpt_airport_id' => $aircraft->airport_id,
        'arr_airport_id' => Airport::factory()->create()->id,
        'source_name'    => 'PirepAircraftStatusTest',
    ]);
}

it('refuses prefile with an aircraft that is not active', function (): void {
    $aircraft = Aircraft::factory()->create(['status' => AircraftStatus::MAINTENANCE]);

    prefileAircraft($aircraft)
        ->assertStatus(400)
        ->assertJsonPath('type', config('phpvms.error_root').'/aircraft-not-active');
});

it('refuses an update that moves a flight to an aircraft that is not active', function (): void {
    $aircraft = Aircraft::factory()->create();
    $grounded = Aircraft::factory()->create(['status' => AircraftStatus::MAINTENANCE]);
    $pirepId = prefileAircraft($aircraft)->assertOk()->json('data.id');

    $this->putJson('/api/pireps/'.$pirepId, ['aircraft_id' => $grounded->id, 'flight_number' => 200])
        ->assertStatus(400)
        ->assertJsonPath('type', config('phpvms.error_root').'/aircraft-not-active');

    expect(Pirep::find($pirepId))
        ->aircraft_id->toBe($aircraft->id)
        ->flight_number->toEqual(100);
});

it('lets a flight go on when its aircraft is grounded meanwhile', function (): void {
    $aircraft = Aircraft::factory()->create();
    $pirepId = prefileAircraft($aircraft)->assertOk()->json('data.id');
    $aircraft->update(['status' => AircraftStatus::MAINTENANCE]);

    $this->putJson('/api/pireps/'.$pirepId, ['aircraft_id' => $aircraft->id, 'flight_number' => 200])->assertOk();
    $this->postJson('/api/pireps/'.$pirepId.'/file', ['flight_time' => 60, 'fuel_used' => 100, 'distance' => 100])->assertOk();

    expect(Pirep::find($pirepId)->state)->toBe(PirepState::PENDING);
});
