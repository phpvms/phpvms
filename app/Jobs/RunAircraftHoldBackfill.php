<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Features\AircraftHolds\Actions\BackfillAircraftHolds;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Take holds for the bids, flight plans, tours and flights already in the
 * database, once an admin turns aircraft blocking on (see
 * SettingsChangeSubscriber). A busy VA has many rows, so it runs off the
 * settings save.
 */
class RunAircraftHoldBackfill implements ShouldQueue
{
    use Queueable;

    public function handle(BackfillAircraftHolds $backfill): void
    {
        $backfill->handle();
    }
}
