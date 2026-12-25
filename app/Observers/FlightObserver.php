<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\Flight;
use App\Services\BidService;

class FlightObserver
{
    /** Soft and force deletes: a bid on a deleted flight can never be flown. */
    public function deleted(Flight $flight): void
    {
        app(BidService::class)->removeBidsForFlights($flight->newCollection([$flight]));
    }
}
