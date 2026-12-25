<?php

declare(strict_types=1);

namespace App\Features\Inbox\Listeners;

use App\Features\Inbox\Inbox;
use App\Features\Inbox\Notifications\ReactionAdded as ReactionAddedNotification;
use App\Features\Reactions\Events\ReactionAdded;
use App\Features\Reactions\Reactables;
use App\Models\User;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * Tells the owner of the thing: never of their own reaction, never twice of the
 * same pilot and emoji, and in one message per thing while it is unread.
 */
final class ReactionAddedListener
{
    public function handle(ReactionAdded $event): void
    {
        $reaction = $event->reaction;

        // A failed notification must not fail the reaction
        rescue(function () use ($reaction): void {
            $subject = Reactables::TYPES[$reaction->reactable_type]::query()->find($reaction->reactable_id);
            $owner = $subject?->user;

            if (!$owner instanceof User || $owner->id === $reaction->user_id) {
                return;
            }

            DB::transaction(function () use ($reaction, $subject, $owner): void {
                // One writer per owner, message or not. A write, because SQLite ignores lockForUpdate
                DB::table('users')->where('id', $owner->id)->update(['id' => $owner->id]);

                $messages = Inbox::query($owner)
                    ->where('type', ReactionAddedNotification::class)
                    ->where('data->reactable_type', $reaction->reactable_type)
                    ->where('data->reactable_id', $reaction->reactable_id)
                    ->get();

                // A removed reaction stays in `seen`, so toggling never sends again
                $seen = $reaction->user_id.':'.$reaction->reaction;

                if ($messages->contains(fn (DatabaseNotification $message): bool => in_array($seen, $message->data['seen'], true))) {
                    return;
                }

                $unread = $messages->first(fn (DatabaseNotification $message): bool => $message->unread());

                if ($unread === null) {
                    Notification::send($owner, new ReactionAddedNotification($reaction, $subject));

                    return;
                }

                $data = $unread->data;
                $data['seen'][] = $seen;
                $data['actor_id'] = $reaction->user_id;

                $unread->forceFill(['data' => $data, 'created_at' => now()])->save();
            });
        });
    }
}
