<?php

declare(strict_types=1);

namespace App\Features\Inbox\Notifications;

use Illuminate\Notifications\Notification;

final class RankChanged extends Notification
{
    public function __construct(private readonly string $old, private readonly string $new) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'old' => $this->old,
            'new' => $this->new,
        ];
    }
}
