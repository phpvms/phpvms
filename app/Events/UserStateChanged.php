<?php

declare(strict_types=1);

namespace App\Events;

use App\Contracts\Event;
use App\Enums\UserState;
use App\Models\User;

/**
 * Event triggered when a user's state changes
 */
class UserStateChanged extends Event
{
    public function __construct(public User $user, public ?UserState $old_state) {}
}
