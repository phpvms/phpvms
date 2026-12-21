<?php

declare(strict_types=1);

namespace App\Features\ActivityFeed\Listeners;

use App\Events\PirepAccepted;
use App\Features\ActivityFeed\Actions\RecordEntry;

/**
 * "Completed {flight}". Written on accept, so a pending or rejected flight never shows.
 */
final readonly class PirepAcceptedListener
{
    public const string KEY = 'pirep.accepted';

    public function __construct(private RecordEntry $record) {}

    public function handle(PirepAccepted $event): void
    {
        $this->record->handle(self::KEY, $event->pirep, $event->pirep->user_id);
    }
}
