<?php

declare(strict_types=1);

namespace App\Notifications\Messages;

use App\Contracts\Notification;
use App\Models\User;
use App\Notifications\Channels\MailChannel;

/**
 * An email staff wrote to a pilot from the admin panel.
 */
class StaffMessage extends Notification
{
    use MailChannel;

    public function __construct(string $subject, string $body)
    {
        $this->setMailable(
            $subject,
            'notifications.mail.user.staff_message',
            ['body' => str($body)->sanitizeHtml()->toString()]
        );
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /** Checked at delivery: the account may have been deleted while the mail was queued. */
    public function shouldSend(object $notifiable, string $channel): bool
    {
        return !$notifiable instanceof User || !$notifiable->isDeletedAccount();
    }
}
