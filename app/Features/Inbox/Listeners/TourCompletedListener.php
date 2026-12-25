<?php

declare(strict_types=1);

namespace App\Features\Inbox\Listeners;

use App\Features\Inbox\Notifications\TourCompleted as Notice;
use App\Features\Tour\Events\TourCompleted;
use Illuminate\Support\Facades\DB;

final class TourCompletedListener
{
    public function handle(TourCompleted $event): void
    {
        // After commit: a failed insert must not poison the caller's transaction
        DB::afterCommit(fn () => rescue(fn () => $event->tour->user?->notify(new Notice($event->tour))));
    }
}
