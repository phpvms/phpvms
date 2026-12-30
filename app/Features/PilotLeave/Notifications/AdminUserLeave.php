<?php

declare(strict_types=1);

namespace App\Features\PilotLeave\Notifications;

use App\Contracts\Notification;
use App\Models\User;
use App\Notifications\Channels\MailChannel;
use App\Services\UserService;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * A pilot went on leave, or came back from it
 */
class AdminUserLeave extends Notification implements ShouldQueue
{
    use MailChannel;

    /**
     * Create a new notification instance.
     */
    public function __construct(
        private readonly User $user,
        public readonly bool $returned = false
    ) {

        $this->setMailable(
            $this->mailSubject(),
            'notifications.mail.admin.user.leave',
            [
                'user'        => $user,
                'title'       => $returned ? 'returned_title' : 'title',
                'lastPirepAt' => app(UserService::class)->findLastPirep($user)?->created_at,
            ]
        );
    }

    protected function mailSubject(): string
    {
        return __('notifications.mail.admin_user_leave.'.($this->returned ? 'returned_subject' : 'subject'));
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
