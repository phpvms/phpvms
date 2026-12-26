<?php

declare(strict_types=1);

namespace App\Features\AircraftHolds\Listeners;

use App\Events\UserBidsChanged;
use App\Features\AircraftHolds\Enums\AircraftReleaseReason;
use App\Features\AircraftHolds\Events\AircraftReleased;
use App\Features\Tour\Enums\TourStatus;
use App\Features\Tour\Models\UserTour;
use App\Models\Aircraft;
use App\Models\Bid;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Takes the aircraft off the bids and tour runs of a pilot who lost their hold
 * without choosing to, so they pick another one instead of keeping a stale
 * assignment. A normal release or transfer leaves them alone, and so does any
 * release while aircraft blocking is off, when recorded holds count for nothing.
 */
class ClearReleasedAircraftFromBids
{
    public function handle(AircraftReleased $event): void
    {
        if (!(bool) setting('operations.block_aircraft', false)) {
            return;
        }

        if ($event->forUserId === null || !in_array($event->reason, [AircraftReleaseReason::Expired, AircraftReleaseReason::Overridden], true)) {
            return;
        }

        // The same pilot taking an expired hold again fires Expired too; the
        // assignment they just made must survive it.
        $current = Aircraft::withTrashed()->find($event->aircraft->getKey());

        if ($current instanceof Aircraft && $current->isHeld() && $current->held_for_user_id === $event->forUserId) {
            return;
        }

        DB::transaction(function () use ($event): void {
            $changed = Bid::query()
                ->where('user_id', $event->forUserId)
                ->where('aircraft_id', $event->aircraft->getKey())
                ->update(['aircraft_id' => null, 'aircraft_released_at' => Carbon::now('UTC')]);

            UserTour::query()
                ->where('user_id', $event->forUserId)
                ->where('aircraft_id', $event->aircraft->getKey())
                ->where('status', TourStatus::InProgress)
                ->update(['aircraft_id' => null]);

            if ($changed > 0) {
                UserBidsChanged::dispatch($event->forUserId);
            }
        });
    }
}
