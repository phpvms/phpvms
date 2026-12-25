<?php

declare(strict_types=1);

namespace App\Features\Reactions\Events;

use App\Contracts\Event;
use App\Features\Reactions\Models\UserReaction;

class ReactionAdded extends Event
{
    public function __construct(public UserReaction $reaction) {}
}
