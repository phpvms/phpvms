<?php

declare(strict_types=1);

namespace App\Features\PilotLeave\Listeners;

use App\Enums\UserState;
use App\Events\UserStateChanged;
use App\Features\Email\Actions\NotifyAdmins;
use App\Features\PilotLeave\Notifications\AdminUserLeave;

/**
 * Tells the admins when a pilot goes on leave, or comes back to active from it
 */
final readonly class UserStateChangedListener
{
    public function __construct(private NotifyAdmins $notifyAdmins) {}

    public function handle(UserStateChanged $event): void
    {
        if ($event->user->state === UserState::ON_LEAVE) {
            $this->notifyAdmins->handle(new AdminUserLeave($event->user));
        } elseif ($event->old_state === UserState::ON_LEAVE && $event->user->state === UserState::ACTIVE) {
            $this->notifyAdmins->handle(new AdminUserLeave($event->user, returned: true));
        }
    }
}
