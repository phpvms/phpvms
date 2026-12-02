<?php

declare(strict_types=1);

use App\Enums\PirepState;
use App\Features\AircraftHolds\Actions\HoldAircraft;
use App\Models\Aircraft;
use App\Models\Flight;
use App\Models\Pirep;
use App\Models\SimBrief;
use App\Models\Subfleet;
use App\Models\User;
use Igaster\LaravelTheme\Facades\Theme;

// With `operations.block_aircraft` on, another pilot's flight plan that no PIREP
// uses yet holds its aircraft. A plan already used by a PIREP holds nothing.
beforeEach(function (): void {
    updateSetting('operations.block_aircraft', true);

    $subfleet = Subfleet::factory()->create();
    $this->flight = Flight::factory()->create();
    $this->flight->subfleets()->attach($subfleet);
    $this->user = User::factory()->create(['simbrief_username' => 'pilot']);

    [$this->free, $this->planned, $this->flown] = Aircraft::factory()
        ->count(3)
        ->create(['subfleet_id' => $subfleet->id])
        ->all();

    $pirep = Pirep::factory()->create(['aircraft_id' => $this->flown->id, 'state' => PirepState::ACCEPTED]);

    $other = User::factory()->create();
    $plan = SimBrief::factory()->create(['user_id' => $other->id, 'aircraft_id' => $this->planned->id]);
    app(HoldAircraft::class)->handle($this->planned, $plan, $other);

    SimBrief::factory()->create(['user_id' => $other->id, 'aircraft_id' => $this->flown->id, 'pirep_id' => $pirep->id]);
});

test('the flight aircraft API leaves out planned aircraft', function (): void {
    apiAs($this->user);

    $aircraft = $this->get('/api/flights/'.$this->flight->id.'/aircraft')->assertOk()->json();

    expect(collect($aircraft)->pluck('id')->all())
        ->toEqualCanonicalizing([$this->free->id, $this->flown->id]);
});

test('the flight aircraft API lists planned aircraft when the setting is off', function (): void {
    updateSetting('operations.block_aircraft', false);
    apiAs($this->user);

    $this->get('/api/flights/'.$this->flight->id.'/aircraft')->assertOk()->assertJsonCount(3);
});

test('the SimBrief aircraft picker leaves out planned aircraft', function (): void {
    updateSetting('general.theme', 'seven');
    updateSetting('simbrief.api_key', 'test-key');
    Theme::set('seven');

    $aircrafts = $this->actingAs($this->user)
        ->get(route('frontend.simbrief.generate', ['flight_id' => $this->flight->id]))
        ->assertOk()
        ->viewData('aircrafts');

    expect($aircrafts->pluck('id')->all())
        ->toEqualCanonicalizing([$this->free->id, $this->flown->id]);
});
