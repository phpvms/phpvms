<?php

declare(strict_types=1);

namespace App\Features\ActivityFeed\Listeners;

use App\Features\ActivityFeed\Actions\ForgetEntries;
use App\Features\Tour\Events\TourExpired;

/**
 * An expired tour leaves the feed.
 */
final readonly class TourExpiredListener
{
    public function __construct(private ForgetEntries $forget) {}

    public function handle(TourExpired $event): void
    {
        $this->forget->handle($event->tour);
    }
}
