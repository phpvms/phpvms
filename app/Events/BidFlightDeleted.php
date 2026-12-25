<?php

declare(strict_types=1);

namespace App\Events;

use App\Contracts\Event;
use App\Models\User;

/** A pilot's bid went because its flight was deleted. */
class BidFlightDeleted extends Event
{
    public function __construct(
        public User $pilot,
        public string $flightId,
        public string $ident,
        public string $route,
    ) {}
}
