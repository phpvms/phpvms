<?php

declare(strict_types=1);

namespace App\Notifications\Messages;

use App\Contracts\Notification;
use App\Models\User;
use App\Notifications\Channels\MailChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;

class UserRejected extends Notification implements ShouldQueue
{
    use MailChannel;
    use Queueable;

    public function __construct(
        private readonly User $user
    ) {

        $this->setMailable(
            $this->mailSubject(),
            'notifications.mail.user.rejected',
            ['user' => $this->user]
        );
    }

    protected function mailSubject(): string
    {
        return __('notifications.mail.user_rejected.subject');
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
