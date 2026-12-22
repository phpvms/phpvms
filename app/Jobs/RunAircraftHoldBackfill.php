<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Features\AircraftHolds\Actions\BackfillAircraftHolds;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Take holds for the bids, flight plans, tours and flights already in the
 * database, once an admin turns aircraft blocking on (see
 * SettingsChangeSubscriber), on the sync connection so the holds exist
 * before the next request.
 */
class RunAircraftHoldBackfill implements ShouldQueue
{
    use Queueable;

    public function handle(BackfillAircraftHolds $backfill): void
    {
        $backfill->handle();
    }
}
