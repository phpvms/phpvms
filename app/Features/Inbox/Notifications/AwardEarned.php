<?php

declare(strict_types=1);

namespace App\Features\Inbox\Notifications;

use App\Models\Award;
use Illuminate\Notifications\Notification;

final class AwardEarned extends Notification
{
    public function __construct(private readonly Award $award) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'award' => $this->award->name,
        ];
    }
}
