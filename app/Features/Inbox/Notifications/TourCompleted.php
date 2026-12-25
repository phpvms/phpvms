<?php

declare(strict_types=1);

namespace App\Features\Inbox\Notifications;

use App\Features\Tour\Models\UserTour;
use Illuminate\Notifications\Notification;

final class TourCompleted extends Notification
{
    public function __construct(private readonly UserTour $tour) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'tour'      => $this->tour->name,
            'bundle_id' => $this->tour->bundle_id,
        ];
    }
}
