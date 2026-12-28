<?php

declare(strict_types=1);

namespace App\Notifications\Messages;

use App\Contracts\Notification;
use App\Models\User;
use App\Notifications\Channels\MailChannel;
use Illuminate\Contracts\Queue\ShouldQueue;

class AdminUserRegistered extends Notification implements ShouldQueue
{
    use MailChannel;

    /**
     * Create a new notification instance.
     */
    public function __construct(
        private readonly User $user
    ) {

        $this->setMailable(
            $this->mailSubject(),
            'notifications.mail.admin.user.registered',
            ['user' => $user]
        );
    }

    protected function mailSubject(): string
    {
        return __('notifications.mail.admin_user_registered.subject');
    }

    /**
     * @return string[]
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'user_id' => $this->user->id,
        ];
    }
}
