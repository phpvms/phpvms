<?php

declare(strict_types=1);

namespace App\Features\Bids\Queries;

use App\Enums\AircraftState;
use App\Enums\AircraftStatus;
use App\Models\Aircraft;
use App\Models\Flight;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Aircraft a pilot may bid with on a flight: parked, active, accepted by the
 * flight, in a subfleet the pilot may fly, and not held for another pilot.
 */
final class EligibleAircraft
{
    /**
     * @return Builder<Aircraft>
     */
    public function for(Flight $flight, User $user, ?int $subfleetId = null): Builder
    {
        return Aircraft::query()
            ->allowedFor($user, $flight)
            ->where('state', AircraftState::PARKED)
            ->where('status', AircraftStatus::ACTIVE)
            ->when($subfleetId !== null, fn (Builder $query): Builder => $query->where('subfleet_id', $subfleetId))
            ->with(['airport', 'subfleet'])
            ->orderBy('icao')
            ->orderBy('registration');
    }
}
