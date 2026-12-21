<?php

declare(strict_types=1);

namespace App\Features\ActivityFeed\Listeners;

use App\Events\PirepCancelled;
use App\Features\ActivityFeed\Actions\ForgetEntries;
use App\Settings\ActivityFeedSettings;

/**
 * A cancelled flight never happened, so every entry it had is removed, unless
 * the admin turned that off.
 */
final readonly class PirepCancelledListener
{
    public function __construct(private ActivityFeedSettings $settings, private ForgetEntries $forget) {}

    public function handle(PirepCancelled $event): void
    {
        if ($this->settings->remove_cancelled_pirep_entries) {
            $this->forget->handle($event->pirep);
        }
    }
}
