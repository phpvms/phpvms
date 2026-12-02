<?php

namespace App\Observers;

use App\Features\AircraftHolds\Actions\ReleaseAircraft;
use App\Models\Aircraft;
use App\Models\SimBrief;
use Illuminate\Support\Facades\Storage;

class SimBriefObserver
{
    /**
     * Drop the stored OFP file and free the aircraft the flight plan held, so
     * deleting or expiring an OFP never leaves its aircraft blocked.
     */
    public function deleted(SimBrief $simbrief): void
    {
        if ($simbrief->ofp_json_path) {
            Storage::delete($simbrief->ofp_json_path);
        }

        if ($simbrief->aircraft instanceof Aircraft) {
            app(ReleaseAircraft::class)->handle($simbrief->aircraft, $simbrief);
        }
    }
}
