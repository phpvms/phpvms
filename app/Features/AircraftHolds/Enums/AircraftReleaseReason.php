<?php

declare(strict_types=1);

namespace App\Features\AircraftHolds\Enums;

/**
 * Why a holder lost its hold on an aircraft.
 *
 * `Released` is the holder finishing normally. `Expired` is its `held_until`
 * passing. `Overridden` is the super admin forcing it free. `Transferred` is
 * another holder taking it over, for the same pilot.
 */
enum AircraftReleaseReason: string
{
    case Released = 'released';
    case Expired = 'expired';
    case Overridden = 'overridden';
    case Transferred = 'transferred';
}
