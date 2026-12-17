<?php

declare(strict_types=1);

namespace App\Features\AircraftHolds\Events;

use App\Contracts\Event;
use App\Models\Aircraft;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/**
 * Fired when a holder takes, retakes or is handed an aircraft.
 *
 * The holder is given as its morph type and key, as stored on the aircraft.
 */
class AircraftHeld extends Event implements ShouldDispatchAfterCommit
{
    public function __construct(
        public Aircraft $aircraft,
        public string $holderType,
        public string $holderId,
        public ?int $forUserId,
        public ?CarbonInterface $until,
    ) {}
}
