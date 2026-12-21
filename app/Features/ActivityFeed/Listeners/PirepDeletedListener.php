<?php

declare(strict_types=1);

namespace App\Features\ActivityFeed\Listeners;

use App\Features\ActivityFeed\Actions\ForgetEntries;
use App\Models\Pirep;

/**
 * A deleted flight (admin delete, or an expired live flight) leaves the feed.
 * Bound to the Eloquent `deleted` event: no app event exists for a delete.
 */
final readonly class PirepDeletedListener
{
    public function __construct(private ForgetEntries $forget) {}

    public function handle(Pirep $pirep): void
    {
        $this->forget->handle($pirep);
    }
}
