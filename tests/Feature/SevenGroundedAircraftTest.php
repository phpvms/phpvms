<?php

declare(strict_types=1);

use App\Enums\AircraftStatus;
use App\Models\Aircraft;
use App\Models\Flight;
use App\Models\Pirep;
use App\Models\User;

it('keeps a grounded aircraft on the seven PIREP edit form', function (): void {
    $user = User::factory()->create();
    $aircraft = Aircraft::factory()->create(['status' => AircraftStatus::MAINTENANCE]);
    $other = Aircraft::factory()->create(['status' => AircraftStatus::MAINTENANCE, 'subfleet_id' => $aircraft->subfleet_id]);
    $pirep = Pirep::factory()->create(['user_id' => $user->id, 'aircraft_id' => $aircraft->id]);

    updateSetting('general.theme', 'seven');

    $list = $this->actingAs($user)->get(route('frontend.pireps.edit', $pirep->id))->assertOk()->viewData('aircraft_list');

    expect(array_replace(...array_values(array_filter($list, is_array(...)))))
        ->toHaveKey($aircraft->id)
        ->not->toHaveKey($other->id);
});

it('refuses the seven SimBrief planning form for a grounded aircraft', function (): void {
    updateSetting('general.theme', 'seven');
    updateSetting('simbrief.api_key', 'key');

    $aircraft = Aircraft::factory()->create(['status' => AircraftStatus::MAINTENANCE]);
    $user = User::factory()->create(['simbrief_username' => 'pilot']);
    $flight = Flight::factory()->create();

    $this->actingAs($user)
        ->get(route('frontend.simbrief.generate', ['flight_id' => $flight->id, 'aircraft_id' => $aircraft->id]))
        ->assertRedirect(route('frontend.flights.index'));

    expect(session('flash_notification')->first()->message)->toBe(__('bids.aircraft_ineligible'));
});
