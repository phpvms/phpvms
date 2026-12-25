<?php

declare(strict_types=1);

namespace App\Events;

use App\Contracts\Event;
use App\Models\User;

/** The hourly expiry removed a pilot's bid. */
class BidExpired extends Event
{
    public function __construct(
        public User $pilot,
        public string $flightId,
        public string $ident,
        public string $route,
    ) {}
}
