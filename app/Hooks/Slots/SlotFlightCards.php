<?php

declare(strict_types=1);

namespace App\Hooks\Slots;

use App\Features\Hooks\RenderHook;
use App\Http\Data\FlightDetailData;
use App\Models\Bid;
use App\Models\User;

/**
 * Render hook for cards on the flight page (airside theme only). `$placement`
 * is `row` (full width of the main column, between the route map and the
 * timeline) or `side` (side column, under the "Before you fly" rail).
 */
final class SlotFlightCards extends RenderHook
{
    public const string ROW = 'row';

    public const string SIDE = 'side';

    public function __construct(
        public readonly string $placement,
        public readonly FlightDetailData $flight,
        public readonly ?Bid $bid,
        public readonly User $user,
    ) {
        parent::__construct();
    }

    public static function name(): string
    {
        return 'flights.detail.cards';
    }
}
