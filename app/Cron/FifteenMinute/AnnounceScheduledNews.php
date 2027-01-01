<?php

declare(strict_types=1);

namespace App\Cron\FifteenMinute;

use App\Contracts\Listener;
use App\Events\CronFifteenMinute;
use App\Services\NewsService;

/**
 * Announces scheduled news that has gone live. The news form only offers
 * quarter-hour times, so an item is announced in the minute it appears.
 */
class AnnounceScheduledNews extends Listener
{
    public function __construct(
        private readonly NewsService $newsSvc,
    ) {}

    public function handle(CronFifteenMinute $event): void
    {
        $this->newsSvc->announceDue();
    }
}
