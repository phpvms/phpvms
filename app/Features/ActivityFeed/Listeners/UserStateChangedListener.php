<?php

declare(strict_types=1);

namespace App\Features\ActivityFeed\Listeners;

use App\Enums\UserState;
use App\Events\UserStateChanged;
use App\Features\ActivityFeed\Actions\ForgetEntries;

/**
 * A pilot marked DELETED (admin form, or UserService::removeUser() for a pilot
 * with flights) keeps the user row, so the deleted listener never runs.
 */
final readonly class UserStateChangedListener
{
    public function __construct(private ForgetEntries $forget) {}

    public function handle(UserStateChanged $event): void
    {
        if ($event->user->state === UserState::DELETED) {
            $this->forget->handle($event->user);
        }
    }
}
