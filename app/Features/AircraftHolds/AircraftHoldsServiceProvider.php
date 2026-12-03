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
use Illuminate\Database\Eloquent\Builder;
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
                $this->releaseAircraftHeldBy($event->pirep);
            },
        );

        // Filament's delete actions never reach PirepService::delete(), so the
        // model event is the only hook that catches every path.
        Pirep::deleting(function (Pirep $pirep): void {
            $this->releaseAircraftHeldBy($pirep);
        });

        // A PIREP moved to another aircraft gives up the one it held, whatever
        // moved it: an admin editing it in Filament, or an ACARS update while
        // it is not in progress. PirepService holds the new one when it should.
        Pirep::updated(function (Pirep $pirep): void {
            if ($pirep->wasChanged('aircraft_id')) {
                $this->releaseAircraftHeldBy($pirep, except: $pirep->aircraft_id);
            }
        });
    }

    /**
     * Release every aircraft recorded against the PIREP, found by holder rather
     * than by its current `aircraft_id`, which may have moved on since the
     * hold was taken.
     */
    private function releaseAircraftHeldBy(Pirep $pirep, int|string|null $except = null): void
    {
        $held = Aircraft::withTrashed()
            ->where('held_by_type', $pirep->getMorphClass())
            ->where('held_by_id', (string) $pirep->getKey())
            ->when($except !== null, fn (Builder $query): Builder => $query->whereKeyNot($except))
            ->get();

        foreach ($held as $aircraft) {
            $this->app->make(ReleaseAircraft::class)->handle($aircraft, $pirep);
        }
    }
}
