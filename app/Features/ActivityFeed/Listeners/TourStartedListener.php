<?php

declare(strict_types=1);

namespace App\Features\ActivityFeed\Listeners;

use App\Features\ActivityFeed\Actions\RecordEntry;
use App\Features\Tour\Events\TourStarted;

/**
 * "Started {tour}".
 */
final readonly class TourStartedListener
{
    public const string KEY = 'tour.started';

    public function __construct(private RecordEntry $record) {}

    public function handle(TourStarted $event): void
    {
        $this->record->handle(self::KEY, $event->tour, $event->tour->user_id);
    }
}
