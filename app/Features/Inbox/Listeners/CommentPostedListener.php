<?php

declare(strict_types=1);

namespace App\Features\Inbox\Listeners;

use App\Features\Comments\Events\CommentPosted;
use App\Features\Inbox\Notifications\CommentAdded;
use Illuminate\Support\Facades\Notification;

/**
 * Notifies the PIREP owner and the replied-to author: never the writer, and once
 * each even when one pilot is both.
 */
final class CommentPostedListener
{
    public function handle(CommentPosted $event): void
    {
        $comment = $event->comment;

        // A failed notification must not fail the comment
        rescue(function () use ($comment): void {
            $recipients = collect([$comment->pirep?->user, $comment->parent?->user])
                ->filter()
                ->unique('id')
                ->where('id', '!=', $comment->user_id);

            Notification::send($recipients, new CommentAdded($comment));
        });
    }
}
