<?php

declare(strict_types=1);

namespace App\Features\ActivityFeed\Listeners;

use App\Features\ActivityFeed\Actions\RecordEntry;
use App\Features\Tour\Events\TourCompleted;

/**
 * "Completed {tour}".
 */
final readonly class TourCompletedListener
{
    public const string KEY = 'tour.completed';

    public function __construct(private RecordEntry $record) {}

    public function handle(TourCompleted $event): void
    {
        $this->record->handle(self::KEY, $event->tour, $event->tour->user_id);
    }
}
