<?php

declare(strict_types=1);

namespace App\Features\Inbox\Actions;

use App\Features\Inbox\Inbox;
use App\Settings\ActivityFeedSettings;

/**
 * Deletes notifications read longer ago than the setting. Unread ones stay.
 */
final class PruneInbox
{
    public function handle(): void
    {
        $days = app(ActivityFeedSettings::class)->inbox_prune_days;

        // A negative value would put the cutoff in the future and delete every read item
        if ($days < 1) {
            return;
        }

        Inbox::query()
            ->where('read_at', '<', now()->subDays($days))
            ->delete();
    }
}
