<?php

declare(strict_types=1);

namespace App\Features\Inbox\Listeners;

use App\Events\PirepAccepted;
use App\Features\Inbox\Notifications\PirepAccepted as Notice;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** Only when a person other than the pilot accepted it. */
final class PirepAcceptedListener
{
    public function handle(PirepAccepted $event): void
    {
        if ($event->automatic || Auth::id() === $event->pirep->user_id) {
            return;
        }

        // After commit: a failed insert must not poison the caller's transaction
        DB::afterCommit(fn () => rescue(fn () => $event->pirep->user?->notify(new Notice($event->pirep))));
    }
}
