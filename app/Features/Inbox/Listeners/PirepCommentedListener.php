<?php

declare(strict_types=1);

namespace App\Features\Inbox\Listeners;

use App\Events\PirepCommentCreated;
use App\Features\Inbox\Notifications\PirepCommented;
use App\Models\Pirep;
use App\Models\PirepComment;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Tells the pilot about a comment someone else wrote on their PIREP, and about
 * the pilot's own, the staff who wrote there before.
 */
final class PirepCommentedListener
{
    public function handle(PirepCommentCreated $event): void
    {
        $comment = $event->comment;

        // After commit: a failed insert must not poison the caller's transaction
        DB::afterCommit(fn () => rescue(function () use ($comment): void {
            $pirep = $comment->pirep;
            $pilot = $pirep?->user;

            if ($pilot === null) {
                return;
            }

            if ($pilot->id !== (int) $comment->user_id) {
                $pilot->notify(new PirepCommented($comment));

                return;
            }

            // One at a time: a failing recipient must not stop the others
            $this->earlierAuthors($pirep, $comment)->each(fn (User $staff) => rescue(function () use ($pirep, $staff, $comment): void {
                if ($pirep->commentsReadableBy($staff)) {
                    $staff->notify(new PirepCommented($comment));
                }
            }));
        }));
    }

    /** @return Collection<int, User> who else wrote on this PIREP before; removed accounts are not returned */
    private function earlierAuthors(Pirep $pirep, PirepComment $comment): Collection
    {
        return User::query()->whereIn('id', PirepComment::query()
            ->where('pirep_id', $pirep->id)
            ->where('id', '<', $comment->id)
            ->where('user_id', '!=', $pirep->user_id)
            ->select('user_id'))->get();
    }
}
