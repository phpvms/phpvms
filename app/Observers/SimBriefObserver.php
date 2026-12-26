<?php

namespace App\Observers;

use App\Events\UserBidsChanged;
use App\Features\AircraftHolds\Actions\ReleaseAircraft;
use App\Models\SimBrief;
use Illuminate\Support\Facades\Storage;

class SimBriefObserver
{
    // The bid list shows the flight's OFP. `updated`, not `saved`: a save that changes nothing must not announce.
    public function created(SimBrief $simbrief): void
    {
        $this->announce($simbrief, $simbrief->flight_id);
    }

    public function updated(SimBrief $simbrief): void
    {
        // The previous one too: filing a PIREP takes the OFP off its flight
        $this->announce($simbrief, $simbrief->flight_id ?? $simbrief->getPrevious()['flight_id'] ?? null);
    }

    /**
     * Drop the stored OFP file and free the aircraft the flight plan held, so
     * deleting or expiring an OFP never leaves its aircraft blocked.
     */
    public function deleted(SimBrief $simbrief): void
    {
        if ($simbrief->ofp_json_path) {
            Storage::delete($simbrief->ofp_json_path);
        }

        app(ReleaseAircraft::class)->handleAllHeldBy($simbrief);

        $this->announce($simbrief, $simbrief->flight_id);
    }

    private function announce(SimBrief $simbrief, ?string $flightId): void
    {
        if ($flightId !== null) {
            UserBidsChanged::dispatch($simbrief->user_id);
        }
    }
}
