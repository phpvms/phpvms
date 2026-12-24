<?php

declare(strict_types=1);

namespace App\Features\Inbox\Listeners;

use App\Events\PirepRejected;
use App\Features\Inbox\Notifications\PirepRejected as Notice;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** Always, unless pilots rejected it themselves. */
final class PirepRejectedListener
{
    public function handle(PirepRejected $event): void
    {
        if (!$event->automatic && Auth::id() === $event->pirep->user_id) {
            return;
        }

        // After commit: a failed insert must not poison the caller's transaction
        DB::afterCommit(fn () => rescue(fn () => $event->pirep->user?->notify(new Notice($event->pirep))));
    }
}
