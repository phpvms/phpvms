<?php

declare(strict_types=1);

namespace App\Features\ActivityFeed;

use App\Events\AwardAwarded;
use App\Events\AwardRemoved;
use App\Events\BidPlaced;
use App\Events\PirepCancelled;
use App\Events\PirepPrefiled;
use App\Events\PirepRejected;
use App\Events\PirepStatusChange;
use App\Events\UserAccepted;
use App\Events\UserStateChanged;
use App\Features\ActivityFeed\Listeners\AwardAwardedListener;
use App\Features\ActivityFeed\Listeners\AwardRemovedListener;
use App\Features\ActivityFeed\Listeners\BidPlacedListener;
use App\Features\ActivityFeed\Listeners\PirepCancelledListener;
use App\Features\ActivityFeed\Listeners\PirepDeletedListener;
use App\Features\ActivityFeed\Listeners\PirepPrefiledListener;
use App\Features\ActivityFeed\Listeners\PirepRejectedListener;
use App\Features\ActivityFeed\Listeners\PirepStatusChangeListener;
use App\Features\ActivityFeed\Listeners\TourCancelledListener;
use App\Features\ActivityFeed\Listeners\TourCompletedListener;
use App\Features\ActivityFeed\Listeners\TourExpiredListener;
use App\Features\ActivityFeed\Listeners\TourStartedListener;
use App\Features\ActivityFeed\Listeners\UserAcceptedListener;
use App\Features\ActivityFeed\Listeners\UserDeletedListener;
use App\Features\ActivityFeed\Listeners\UserStateChangedListener;
use App\Features\Tour\Events\TourCancelled;
use App\Features\Tour\Events\TourCompleted;
use App\Features\Tour\Events\TourExpired;
use App\Features\Tour\Events\TourStarted;
use App\Models\Pirep;
use App\Models\User;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

/**
 * Wires the feed listeners, one per event.
 *
 * Registered here rather than discovered: `withEvents()` in `bootstrap/app.php`
 * scans `app/Cron` and `app/Listeners` only.
 */
class ActivityFeedServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Record
        Event::listen(PirepPrefiled::class, PirepPrefiledListener::class);
        Event::listen(PirepStatusChange::class, PirepStatusChangeListener::class);
        Event::listen(BidPlaced::class, BidPlacedListener::class);
        Event::listen(AwardAwarded::class, AwardAwardedListener::class);
        Event::listen(TourStarted::class, TourStartedListener::class);
        Event::listen(TourCompleted::class, TourCompletedListener::class);
        Event::listen(UserAccepted::class, UserAcceptedListener::class);

        // Clean up: a subject that is gone or no longer counts takes its entries with it
        Event::listen(PirepCancelled::class, PirepCancelledListener::class);
        Event::listen(PirepRejected::class, PirepRejectedListener::class);
        Event::listen(AwardRemoved::class, AwardRemovedListener::class);
        Event::listen(TourCancelled::class, TourCancelledListener::class);
        Event::listen(TourExpired::class, TourExpiredListener::class);
        Pirep::deleted(PirepDeletedListener::class);
        User::deleted(UserDeletedListener::class);
        Event::listen(UserStateChanged::class, UserStateChangedListener::class);
    }
}
