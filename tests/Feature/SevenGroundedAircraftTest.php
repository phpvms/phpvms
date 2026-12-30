<?php

declare(strict_types=1);

use App\Enums\AircraftStatus;
use App\Models\Aircraft;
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
