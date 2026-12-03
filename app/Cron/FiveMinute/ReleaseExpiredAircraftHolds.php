<?php

namespace App\Cron\FiveMinute;

use App\Contracts\Listener;
use App\Events\CronFiveMinute;
use App\Features\AircraftHolds\Enums\AircraftReleaseReason;
use App\Features\AircraftHolds\Events\AircraftReleased;
use App\Features\AircraftHolds\Support\HoldWriter;
use App\Models\Aircraft;
use Carbon\Carbon;
use Illuminate\Support\Arr;

/**
 * Frees aircraft whose hold has run out, so the recorded holder stops showing
 * on them and the pilot's bids stop pointing at them. Does nothing while
 * aircraft blocking is off: recorded holds are ignored then, and the backfill
 * reconciles them when blocking is turned back on.
 */
class ReleaseExpiredAircraftHolds extends Listener
{
    public function __construct(
        private readonly HoldWriter $writer,
        private readonly int $chunkSize = 500,
    ) {}

    /**
     * Walks the expired holds by id rather than by offset: each row cleared
     * drops out of the query, so offset pages would skip the rows after it.
     */
    public function handle(CronFiveMinute $event): void
    {
        if (!(bool) setting('operations.block_aircraft', false)) {
            return;
        }

        Aircraft::withTrashed()
            ->whereNotNull('held_by_type')
            ->where('held_until', '<=', Carbon::now('UTC'))
            ->lazyById($this->chunkSize)
            ->each(function (Aircraft $aircraft): void {
                $held = Arr::only($aircraft->getRawOriginal(), HoldWriter::COLUMNS);

                // Only if the row is still the one selected: a renewal landing
                // in between must survive.
                if (!$this->writer->compareAndSet($aircraft, $held, array_fill_keys(HoldWriter::COLUMNS, null))) {
                    return;
                }

                AircraftReleased::dispatch(
                    $aircraft,
                    $held['held_by_type'],
                    $held['held_by_id'],
                    $held['held_for_user_id'] === null ? null : (int) $held['held_for_user_id'],
                    AircraftReleaseReason::Expired,
                );
            });
    }
}
