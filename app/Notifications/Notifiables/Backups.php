<?php

declare(strict_types=1);

namespace App\Notifications\Notifiables;

use Illuminate\Notifications\Notifiable;

class Backups
{
    use Notifiable;

    public function routeNotificationForMail(): ?string
    {
        return setting('general.admin_email');
    }

    public function routeNotificationForSlack(): ?string
    {
        return config('backup.notifications.slack.webhook_url');
    }

    public function getKey(): int
    {
        return 1;
    }
}
