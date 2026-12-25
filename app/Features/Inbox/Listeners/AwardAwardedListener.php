<?php

declare(strict_types=1);

namespace App\Features\Inbox\Listeners;

use App\Events\AwardAwarded;
use App\Features\Inbox\Notifications\AwardEarned;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class AwardAwardedListener
{
    public function handle(AwardAwarded $event): void
    {
        // After commit: a failed insert must not poison the caller's transaction
        DB::afterCommit(fn () => rescue(function () use ($event): void {
            // Relations loaded on the event's own row would be queried again by queued listeners
            $award = $event->userAward->withoutRelations()->award;

            if ($award !== null) {
                // Only the key is needed, and the nightly sweep must not load each pilot
                new User()->forceFill(['id' => $event->userAward->user_id])->notify(new AwardEarned($award));
            }
        }));
    }
}
