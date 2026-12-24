<?php

declare(strict_types=1);

namespace App\Features\Inbox\Notifications;

use App\Features\Comments\Models\PirepUserComment;
use App\Features\Inbox\Inbox;
use App\Models\User;
use Illuminate\Notifications\Notification;

/**
 * Someone commented on your PIREP, or replied to your comment. Carries no comment
 * text: the inbox reads it live, so a hidden or deleted comment stays private.
 */
class CommentAdded extends Notification
{
    public function __construct(private readonly PirepUserComment $comment) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(User $notifiable): array
    {
        return [
            'comment_id' => $this->comment->id,
            'pirep_id'   => $this->comment->pirep_id,
            'is_reply'   => $this->comment->parent?->user_id === $notifiable->id,
            'url'        => Inbox::commentUrl($this->comment->pirep_id, $this->comment->id),
        ];
    }
}
