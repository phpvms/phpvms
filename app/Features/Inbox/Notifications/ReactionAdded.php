<?php

declare(strict_types=1);

namespace App\Features\Inbox\Notifications;

use App\Features\ActivityFeed\Models\FeedEntry;
use App\Features\Comments\Models\PirepUserComment;
use App\Features\Reactions\Models\UserReaction;
use App\Models\Pirep;
use App\Models\User;
use App\Models\UserAward;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notification;

/**
 * Someone reacted to something of yours. One message per thing while unread;
 * `seen` holds each "pilot:reaction" it has already told of.
 */
class ReactionAdded extends Notification
{
    public function __construct(private readonly UserReaction $reaction, private readonly Model $subject) {}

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
        $subject = $this->subject;

        return [
            'reactable_type' => $this->reaction->reactable_type,
            'reactable_id'   => $this->reaction->reactable_id,
            'actor_id'       => $this->reaction->user_id,
            'seen'           => [$this->reaction->user_id.':'.$this->reaction->reaction],
            'comment_id'     => $subject instanceof PirepUserComment ? $subject->id : null,
            'pirep_id'       => match (true) {
                $subject instanceof Pirep            => $subject->id,
                $subject instanceof PirepUserComment => $subject->pirep_id,
                default                              => null,
            },
            'ident' => match (true) {
                $subject instanceof Pirep            => $subject->ident,
                $subject instanceof PirepUserComment => $subject->pirep?->ident,
                $subject instanceof UserAward        => $subject->award?->name,
                $subject instanceof FeedEntry        => null,
                default                              => null,
            },
        ];
    }
}
