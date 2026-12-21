<?php

declare(strict_types=1);

namespace App\Events;

use App\Contracts\Event;
use App\Models\Bid;

/**
 * A pilot placed a new bid. Not fired when an existing bid is repeated, nor
 * for the bids that start a tour: TourStarted announces those.
 */
class BidPlaced extends Event
{
    public function __construct(public Bid $bid) {}
}
