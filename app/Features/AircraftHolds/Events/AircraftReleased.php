<?php

declare(strict_types=1);

namespace App\Features\AircraftHolds\Events;

use App\Contracts\Event;
use App\Features\AircraftHolds\Enums\AircraftReleaseReason;
use App\Models\Aircraft;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/**
 * Fired when a holder loses its hold on an aircraft.
 *
 * The previous holder is given as its morph type and key, since the holder
 * row may already be gone.
 */
class AircraftReleased extends Event implements ShouldDispatchAfterCommit
{
    public function __construct(
        public Aircraft $aircraft,
        public string $holderType,
        public string $holderId,
        public ?int $forUserId,
        public AircraftReleaseReason $reason,
    ) {}
}
