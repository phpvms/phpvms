<?php

declare(strict_types=1);

namespace App\Features\ActivityFeed\Listeners;

use App\Events\PirepRejected;
use App\Features\ActivityFeed\Actions\ForgetEntries;

/**
 * A rejected flight leaves the feed, with every entry it had.
 */
final readonly class PirepRejectedListener
{
    public function __construct(private ForgetEntries $forget) {}

    public function handle(PirepRejected $event): void
    {
        $this->forget->handle($event->pirep);
    }
}
