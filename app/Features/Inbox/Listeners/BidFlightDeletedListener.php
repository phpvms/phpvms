<?php

declare(strict_types=1);

namespace App\Features\Inbox\Listeners;

use App\Events\BidFlightDeleted;
use App\Features\Inbox\Notifications\BidFlightDeleted as Notice;
use Illuminate\Support\Facades\DB;

final class BidFlightDeletedListener
{
    public function handle(BidFlightDeleted $event): void
    {
        // After commit: a failed insert must not poison the caller's transaction
        DB::afterCommit(fn () => rescue(fn () => $event->pilot->notify(new Notice($event))));
    }
}
