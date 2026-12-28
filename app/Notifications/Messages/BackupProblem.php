<?php

declare(strict_types=1);

namespace App\Notifications\Messages;

use App\Contracts\Notification;
use App\Notifications\Channels\MailChannel;

class BackupProblem extends Notification
{
    use MailChannel;

    public function __construct(string $title, string $reason)
    {
        $this->setMailable($title, 'notifications.mail.admin.backup.problem', ['title' => $title, 'reason' => $reason]);
    }

    /**
     * @return string[]
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }
}
