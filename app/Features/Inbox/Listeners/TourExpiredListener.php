<?php

declare(strict_types=1);

namespace App\Features\Inbox\Listeners;

use App\Features\Inbox\Notifications\TourExpired as Notice;
use App\Features\Tour\Events\TourExpired;
use Illuminate\Support\Facades\DB;

final class TourExpiredListener
{
    public function handle(TourExpired $event): void
    {
        // After commit: a failed insert must not poison the caller's transaction
        DB::afterCommit(fn () => rescue(fn () => $event->tour->user?->notify(new Notice($event->tour))));
    }
}
