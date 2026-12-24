<?php

declare(strict_types=1);

namespace App\Events;

use App\Contracts\Event;
use App\Models\User;

/** The bid is already gone, so this carries what is left to say about it. */
class BidRemovedByAdmin extends Event
{
    public function __construct(
        public User $pilot,
        public ?string $flightId = null,
        public ?string $ident = null,
        public ?string $route = null,
        public ?string $tour = null,
    ) {}
}
