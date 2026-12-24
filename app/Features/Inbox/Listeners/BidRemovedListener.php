<?php

declare(strict_types=1);

namespace App\Features\Inbox\Listeners;

use App\Events\BidRemovedByAdmin;
use App\Features\Inbox\Notifications\BidRemoved;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

final class BidRemovedListener
{
    public function handle(BidRemovedByAdmin $event): void
    {
        if ($event->pilot->id === Auth::id()) {
            return;
        }

        // After commit: a failed insert must not poison the caller's transaction
        DB::afterCommit(fn () => rescue(fn () => $event->pilot->notify(new BidRemoved($event))));
    }
}
