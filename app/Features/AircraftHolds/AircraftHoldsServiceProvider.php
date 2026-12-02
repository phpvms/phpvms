<?php

declare(strict_types=1);

namespace App\Features\AircraftHolds;

use App\Events\PirepCancelled;
use App\Events\PirepFiled;
use App\Features\AircraftHolds\Actions\ReleaseAircraft;
use App\Features\AircraftHolds\Events\AircraftReleased;
use App\Features\AircraftHolds\Listeners\ClearReleasedAircraftFromBids;
use App\Models\Aircraft;
use App\Models\Pirep;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

/**
 * Wires the aircraft hold slice's listeners.
 *
 * Registered here rather than discovered: `withEvents()` in `bootstrap/app.php`
 * scans `app/Cron` and `app/Listeners` only, and the deletion hook is an
 * Eloquent model event, which discovery cannot see at all.
 */
class AircraftHoldsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Event::listen(AircraftReleased::class, ClearReleasedAircraftFromBids::class);

        // A flight that is filed or cancelled (by the pilot, or by
        // RemoveExpiredLiveFlights) no longer needs its aircraft.
        Event::listen(
            [PirepFiled::class, PirepCancelled::class],
            function (PirepFiled|PirepCancelled $event): void {
                $this->releaseAircraftOf($event->pirep);
            },
        );

        // Filament's delete actions never reach PirepService::delete(), so the
        // model event is the only hook that catches every path.
        Pirep::deleting(function (Pirep $pirep): void {
            $this->releaseAircraftOf($pirep);
        });
    }

    private function releaseAircraftOf(Pirep $pirep): void
    {
        $aircraft = Aircraft::withTrashed()->find($pirep->aircraft_id);
        if ($aircraft instanceof Aircraft) {
            $this->app->make(ReleaseAircraft::class)->handle($aircraft, $pirep);
        }
    }
}
