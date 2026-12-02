<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Features\AircraftHolds\Exceptions\AircraftAlreadyHeld;
use App\Models\Aircraft;

/**
 * A bid holds the aircraft. Kept as its own type for existing catches and
 * API clients; catch `AircraftAlreadyHeld` to cover every holder.
 */
class BidExistsForAircraft extends AircraftAlreadyHeld
{
    public function __construct(Aircraft $aircraft)
    {
        parent::__construct($aircraft, 'A bid already exists for this aircraft');
    }

    /**
     * Return the RFC 7807 error type (without the URL root)
     */
    public function getErrorType(): string
    {
        return 'bid-exists';
    }
}
