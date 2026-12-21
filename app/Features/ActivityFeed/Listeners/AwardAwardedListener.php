<?php

declare(strict_types=1);

namespace App\Features\ActivityFeed\Listeners;

use App\Events\AwardAwarded;
use App\Features\ActivityFeed\Actions\RecordEntry;

/**
 * "Earned {award}".
 */
final readonly class AwardAwardedListener
{
    public const string KEY = 'award.earned';

    public function __construct(private RecordEntry $record) {}

    public function handle(AwardAwarded $event): void
    {
        $this->record->handle(self::KEY, $event->userAward, $event->userAward->user_id);
    }
}
