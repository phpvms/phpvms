<?php

namespace App\Observers;

use App\Models\Airport;
use App\Models\File;
use App\Services\FileService;

/**
 * Make sure that the fields are properly capitalized
 */
class AirportObserver
{
    public function creating(Airport $airport): void
    {
        if (filled($airport->iata)) {
            $airport->iata = strtoupper(trim((string) $airport->iata));
        }

        $airport->icao = strtoupper(trim($airport->icao));

        // An airport id is its own value, not a second copy of the ICAO -- it
        // just has no other source yet. Seed it from the ICAO only when the
        // caller gave us nothing, so a caller that supplies an id keeps it.
        if (blank($airport->id)) {
            $airport->id = $airport->icao;
        }
    }

    public function updating(Airport $airport): void
    {
        if (filled($airport->iata)) {
            $airport->iata = strtoupper(trim((string) $airport->iata));
        }

        $airport->icao = strtoupper(trim($airport->icao));
    }

    /**
     * Only a hub can have airlines.
     */
    public function updated(Airport $airport): void
    {
        if ($airport->wasChanged('hub') && !$airport->hub) {
            $this->unlinkAirlines($airport);
        }
    }

    /**
     * Whatever uses the airport would be left without it.
     */
    public function forceDeleting(Airport $airport): bool
    {
        return !Airport::withTrashed()->whereKey($airport->id)->inUse()->exists();
    }

    public function forceDeleted(Airport $airport): void
    {
        $this->unlinkAirlines($airport);
        $airport->files()->each(fn (File $file) => app(FileService::class)->removeFile($file));
    }

    /**
     * On the pivot itself, so links to deleted airlines go too.
     */
    private function unlinkAirlines(Airport $airport): void
    {
        $airport->airlines()->newPivotStatement()->where('airport_id', $airport->id)->delete();
    }
}
