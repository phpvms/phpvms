<?php

declare(strict_types=1);

namespace App\Features\ActivityFeed\Listeners;

use App\Events\BidPlaced;
use App\Features\ActivityFeed\Actions\RecordEntry;

/**
 * "Reserved flight {flight}, aircraft {registration}". A bid is deleted once it
 * is flown, so what the entry shows is kept in its data. An aircraft attached
 * to the bid later is not added: the entry shows the bid as it was placed.
 */
final readonly class BidPlacedListener
{
    public const string KEY = 'bid.placed';

    public function __construct(private RecordEntry $record) {}

    public function handle(BidPlaced $event): void
    {
        $bid = $event->bid->loadMissing(['flight.dpt_airport', 'flight.arr_airport', 'aircraft']);

        $this->record->handle(self::KEY, $bid, $bid->user_id, [
            'flight_id'    => $bid->flight_id,
            'flight'       => $bid->flight?->ident,
            'dpt'          => $bid->flight?->dpt_airport?->icao,
            'arr'          => $bid->flight?->arr_airport?->icao,
            'registration' => $bid->aircraft?->registration,
        ]);
    }
}
