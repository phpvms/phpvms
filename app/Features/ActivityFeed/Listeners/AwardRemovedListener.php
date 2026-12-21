<?php

declare(strict_types=1);

namespace App\Features\ActivityFeed\Listeners;

use App\Events\AwardRemoved;
use App\Features\ActivityFeed\Actions\ForgetEntries;

/**
 * A removed award leaves the feed.
 */
final readonly class AwardRemovedListener
{
    public function __construct(private ForgetEntries $forget) {}

    public function handle(AwardRemoved $event): void
    {
        $this->forget->handle($event->userAward);
    }
}
