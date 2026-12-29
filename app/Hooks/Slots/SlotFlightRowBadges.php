<?php

declare(strict_types=1);

namespace App\Hooks\Slots;

use App\Features\Hooks\RenderHook;
use App\Http\Data\FlightDispatchPolicyData;
use App\Http\Data\FlightListItemData;

/**
 * Render hook after the badges next to the flight number, in each row of the
 * flight search (airside theme only).
 */
final class SlotFlightRowBadges extends RenderHook
{
    public function __construct(
        public readonly FlightListItemData $flight,
        public readonly FlightDispatchPolicyData $policy,
    ) {
        parent::__construct();
    }

    public static function name(): string
    {
        return 'flights.row.badges';
    }
}
