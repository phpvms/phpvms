<?php

declare(strict_types=1);

namespace App\Features\Inbox\Listeners;

use App\Events\BidExpired;
use App\Features\Inbox\Notifications\BidExpired as Notice;
use Illuminate\Support\Facades\DB;

final class BidExpiredListener
{
    public function handle(BidExpired $event): void
    {
        // After commit: a failed insert must not poison the caller's transaction
        DB::afterCommit(fn () => rescue(fn () => $event->pilot->notify(new Notice($event))));
    }
}
