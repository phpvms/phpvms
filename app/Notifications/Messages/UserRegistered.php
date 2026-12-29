<?php

declare(strict_types=1);

namespace App\Notifications\Messages;

use App\Contracts\Notification;
use App\Models\User;
use App\Notifications\Channels\MailChannel;
use App\Support\Branding;
use Illuminate\Contracts\Queue\ShouldQueue;

class UserRegistered extends Notification implements ShouldQueue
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
            'notifications.mail.user.registered',
            ['user' => $this->user]
        );
    }

    protected function mailSubject(): string
    {
        return __('notifications.mail.user_registered.subject', ['app' => app(Branding::class)->name()]);
    }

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
