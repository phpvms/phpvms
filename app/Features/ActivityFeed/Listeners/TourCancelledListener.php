<?php

declare(strict_types=1);

namespace App\Features\ActivityFeed\Listeners;

use App\Features\ActivityFeed\Actions\ForgetEntries;
use App\Features\Tour\Events\TourCancelled;

/**
 * A cancelled tour leaves the feed.
 */
final readonly class TourCancelledListener
{
    public function __construct(private ForgetEntries $forget) {}

    public function handle(TourCancelled $event): void
    {
        $this->forget->handle($event->tour);
    }
}
