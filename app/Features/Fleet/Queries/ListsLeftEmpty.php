<?php

declare(strict_types=1);

namespace App\Features\Fleet\Queries;

use App\Features\Fleet\Data\FleetSelection;
use App\Features\Fleet\Enums\FleetOwner;
use App\Models\FleetAssignment;
use App\Models\FleetGroup;
use Illuminate\Database\Eloquent\Builder;

/**
 * Counts the flights or bundles whose own list would lose its last live entry,
 * which makes flights fall back.
 */
final class ListsLeftEmpty
{
    /**
     * SQLite before 3.32 binds 999 values, and the owners are bound twice.
     */
    private const int CHUNK = 400;

    /**
     * When these entries are taken off their lists.
     *
     * @param array<int|string> $ownerIds
     */
    public function without(FleetOwner $owner, array $ownerIds, FleetSelection $removed): int
    {
        if ($removed->isEmpty()) {
            return 0;
        }

        $count = 0;

        foreach (array_chunk($ownerIds, self::CHUNK) as $ids) {
            $live = FleetAssignment::query()->live()->whereIn($owner->value, $ids);

            $kept = $live->clone()
                ->select($owner->value)
                ->where(fn (Builder $entries): Builder => $entries
                    ->where(fn (Builder $entry): Builder => $this->notIn($entry, 'subfleet_id', $removed->subfleetIds))
                    ->orWhere(fn (Builder $entry): Builder => $this->notIn($entry, 'aircraft_id', $removed->aircraftIds))
                    ->orWhere(fn (Builder $entry): Builder => $this->notIn($entry, 'group_id', $removed->groupIds)));

            $count += $live->whereNotIn($owner->value, $kept)->distinct()->count($owner->value);
        }

        return $count;
    }

    /**
     * When their lists are replaced with these entries.
     *
     * @param array<int|string> $ownerIds
     */
    public function replacedWith(FleetOwner $owner, array $ownerIds, FleetSelection $entries): int
    {
        // The picker only offers live subfleets and aircraft, but a group can be empty.
        if ($entries->subfleetIds !== []
            || $entries->aircraftIds !== []
            || FleetGroup::query()->whereKey($entries->groupIds)->live()->exists()) {
            return 0;
        }

        $count = 0;

        foreach (array_chunk($ownerIds, self::CHUNK) as $ids) {
            $count += FleetAssignment::query()->live()->whereIn($owner->value, $ids)->distinct()->count($owner->value);
        }

        return $count;
    }

    /**
     * @param  Builder<FleetAssignment> $entries
     * @param  array<int|string>        $ids
     * @return Builder<FleetAssignment>
     */
    private function notIn(Builder $entries, string $column, array $ids): Builder
    {
        return $entries->whereNotNull($column)->whereIntegerNotInRaw($column, $ids);
    }
}
