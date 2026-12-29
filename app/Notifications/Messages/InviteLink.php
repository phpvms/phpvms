<?php

declare(strict_types=1);

namespace App\Notifications\Messages;

use App\Contracts\Notification;
use App\Models\Invite;
use App\Notifications\Channels\MailChannel;
use App\Support\Branding;

class InviteLink extends Notification
{
    use MailChannel;

    /**
     * Create a new notification instance.
     */
    public function __construct(
        private readonly Invite $invite
    ) {

        $this->setMailable(
            $this->mailSubject(),
            'notifications.mail.user.invite',
            ['invite' => $invite]
        );
    }

    protected function mailSubject(): string
    {
        return __('notifications.mail.invite.subject', ['app' => app(Branding::class)->name()]);
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the array representation of the notification.
     */
    public function toArray(object $notifiable): array
    {
        return [
            'invite_id' => $this->invite->id,
        ];
    }
}
