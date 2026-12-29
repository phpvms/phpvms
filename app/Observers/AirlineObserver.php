<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\Airline;

class AirlineObserver
{
    public function forceDeleted(Airline $airline): void
    {
        // On the pivot itself, so links to deleted airports go too.
        $airline->hubs()->newPivotStatement()->where('airline_id', $airline->id)->delete();
    }
}
