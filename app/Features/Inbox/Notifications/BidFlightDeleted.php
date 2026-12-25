<?php

declare(strict_types=1);

namespace App\Features\Inbox\Notifications;

use App\Events\BidFlightDeleted as Removed;
use Illuminate\Notifications\Notification;

final class BidFlightDeleted extends Notification
{
    public function __construct(private readonly Removed $removed) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'flight_id' => $this->removed->flightId,
            'ident'     => $this->removed->ident,
            'route'     => $this->removed->route,
        ];
    }
}
