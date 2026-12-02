<?php

declare(strict_types=1);

namespace App\Features\AircraftHolds\Contracts;

/**
 * Implemented by models that can hold an aircraft, so admins and pilots can
 * see who holds it and follow a link to the holder.
 */
interface HoldsAircraft
{
    /**
     * Short human readable description of the holder, e.g. "Bid #12".
     */
    public function aircraftHoldLabel(): string;

    /**
     * Where an admin can see the holder, if anywhere.
     */
    public function aircraftHoldUrl(): ?string;
}
