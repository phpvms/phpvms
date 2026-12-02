<?php

declare(strict_types=1);

namespace App\Features\AircraftHolds;

use App\Features\AircraftHolds\Events\AircraftReleased;
use App\Features\AircraftHolds\Listeners\ClearReleasedAircraftFromBids;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

/**
 * Wires the aircraft hold slice's listeners.
 *
 * Registered here rather than discovered: `withEvents()` in `bootstrap/app.php`
 * scans `app/Cron` and `app/Listeners` only.
 */
class AircraftHoldsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Event::listen(AircraftReleased::class, ClearReleasedAircraftFromBids::class);
    }
}
