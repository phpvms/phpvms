<?php

declare(strict_types=1);

namespace App\Events;

use App\Contracts\Event;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/**
 * A pilot's bid list changed: a bid was placed, removed or given another
 * aircraft, or the OFP of a flight was made, changed or removed.
 * Carries no detail, so a listener reads the current list. One operation on
 * several bids may fire it more than once.
 */
class UserBidsChanged extends Event implements ShouldDispatchAfterCommit
{
    public function __construct(public int $userId) {}
}
