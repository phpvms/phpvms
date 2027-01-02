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
        return $this->query($flight, $user, $subfleetId);
    }

    /**
     * Also the aircraft of the pilot's bid on the flight when the flight's list
     * has dropped it since: a PIREP with it is still accepted, so its OFP is too.
     *
     * @return Builder<Aircraft>
     */
    public function forPlanning(Flight $flight, User $user): Builder
    {
        $bookedId = $user->bids()->where('flight_id', $flight->id)->value('aircraft_id');

        return $this->query($flight, $user, bookedId: $bookedId);
    }

    /**
     * @return Builder<Aircraft>
     */
    private function query(Flight $flight, User $user, ?int $subfleetId = null, ?int $bookedId = null): Builder
    {
        return Aircraft::query()
            ->allowedFor($user, $flight, $bookedId)
            ->where('state', AircraftState::PARKED)
            ->where('status', AircraftStatus::ACTIVE)
            ->when($subfleetId !== null, fn (Builder $query): Builder => $query->where('subfleet_id', $subfleetId))
            ->with(['airport', 'subfleet'])
            ->orderBy('icao')
            ->orderBy('registration');
    }
}
