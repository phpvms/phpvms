<?php

declare(strict_types=1);

namespace App\Features\Inbox\Listeners;

use App\Events\PirepCommentCreated;
use App\Features\Inbox\Notifications\PirepCommented;
use Illuminate\Support\Facades\DB;

/** A comment on the pilot's PIREP that the pilot did not write. */
final class PirepCommentedListener
{
    public function handle(PirepCommentCreated $event): void
    {
        $comment = $event->comment;

        // After commit: a failed insert must not poison the caller's transaction
        DB::afterCommit(fn () => rescue(function () use ($comment): void {
            $pilot = $comment->pirep?->user;

            if ($pilot !== null && $pilot->id !== (int) $comment->user_id) {
                $pilot->notify(new PirepCommented($comment));
            }
        }));
    }
}
