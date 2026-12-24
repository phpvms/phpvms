<?php

declare(strict_types=1);

namespace App\Features\Inbox\Notifications;

use App\Models\Pirep;
use Illuminate\Notifications\Notification;

final class PirepRejected extends Notification
{
    public function __construct(private readonly Pirep $pirep) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'pirep_id' => $this->pirep->id,
            'ident'    => $this->pirep->ident,
            'url'      => route('frontend.pireps.show', $this->pirep->id, false),
        ];
    }
}
