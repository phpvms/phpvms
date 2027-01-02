<?php

declare(strict_types=1);

namespace App\Features\Fleet\Queries;

use App\Features\Fleet\Data\FleetSelection;
use App\Features\Fleet\Enums\FleetOwner;
use App\Models\FleetAssignment;
use Generator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Reads whole lists as they are stored, deleted targets included, one owner at
 * a time.
 */
final class StoredFleetLists
{
    /**
     * @param  Builder<FleetAssignment>              $entries must not leave out part of an owner's list
     * @return Generator<int|string, FleetSelection> keyed by owner id
     */
    public function read(FleetOwner $owner, Builder $entries): Generator
    {
        $rows = $entries
            ->whereNotNull($owner->value)
            ->orderBy($owner->value)
            ->toBase()
            ->select([$owner->value, 'subfleet_id', 'aircraft_id', 'group_id'])
            ->cursor();

        $current = null;
        $ids = [];

        foreach ($rows as $row) {
            $ownerId = $row->{$owner->value};

            if ($current !== null && $ownerId !== $current) {
                yield $current => new FleetSelection(...$ids);
                $ids = [];
            }

            $current = $ownerId;

            match (true) {
                $row->subfleet_id !== null => $ids['subfleetIds'][] = (int) $row->subfleet_id,
                $row->aircraft_id !== null => $ids['aircraftIds'][] = (int) $row->aircraft_id,
                default                    => $ids['groupIds'][] = (int) $row->group_id,
            };
        }

        if ($current !== null) {
            yield $current => new FleetSelection(...$ids);
        }
    }
}
