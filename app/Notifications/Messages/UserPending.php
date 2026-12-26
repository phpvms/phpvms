<?php

declare(strict_types=1);

namespace App\Notifications\Messages;

use App\Contracts\Notification;
use App\Models\User;
use App\Notifications\Channels\MailChannel;
use Illuminate\Contracts\Queue\ShouldQueue;

class UserPending extends Notification implements ShouldQueue
{
    use MailChannel;

    public function __construct(
        private readonly User $user
    ) {

        $this->setMailable(
            $this->mailSubject(),
            'notifications.mail.user.pending',
            ['user' => $this->user]
        );
    }

    protected function mailSubject(): string
    {
        return __('notifications.mail.user_pending.subject');
    }

    public function via($notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the array representation of the notification.
     *
     * @param mixed $notifiable
     */
    public function toArray($notifiable): array
    {
        return [
            'user_id' => $this->user->id,
        ];
    }
}
