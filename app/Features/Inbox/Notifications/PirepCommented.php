<?php

declare(strict_types=1);

namespace App\Features\Inbox\Notifications;

use App\Models\PirepComment;
use Illuminate\Notifications\Notification;

final class PirepCommented extends Notification
{
    public function __construct(private readonly PirepComment $comment) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'pirep_comment_id' => $this->comment->id,
            'pirep_id'         => $this->comment->pirep_id,
            'url'              => route('frontend.pireps.show', $this->comment->pirep_id, false).'#staff-comments',
        ];
    }
}
