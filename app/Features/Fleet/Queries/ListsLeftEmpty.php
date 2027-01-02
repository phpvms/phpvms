<?php

declare(strict_types=1);

namespace App\Features\Fleet\Queries;

use App\Features\Fleet\Data\FleetSelection;
use App\Features\Fleet\Enums\FleetOwner;
use App\Models\Aircraft;
use App\Models\FleetAssignment;
use App\Models\FleetGroup;
use App\Models\Flight;
use App\Models\FlightBundle;
use App\Models\Subfleet;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;

/**
 * Counts the flights or bundles whose own list would lose its last live entry,
 * which makes flights fall back.
 */
final readonly class ListsLeftEmpty
{
    /**
     * SQLite before 3.32 binds 999 values, and the owners are bound twice.
     */
    private const int CHUNK = 400;

    public function __construct(private FlightsAccepting $accepting) {}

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
     * When these subfleets and aircraft are deleted, whoever lists them. Deleted
     * flights and bundles do not count.
     */
    public function whenDeleted(FleetOwner $owner, FleetSelection $deleted): int
    {
        $owners = match ($owner) {
            FleetOwner::Flight => Flight::query(),
            FleetOwner::Bundle => FlightBundle::query(),
            FleetOwner::Group  => throw new InvalidArgumentException('GroupsLeftEmpty finds the groups.'),
        };

        return $owners->whereIn('id', $this->ownersEmptied($owner, $deleted))->count();
    }

    /**
     * The owners whose last live entry goes when these subfleets and aircraft
     * are deleted. A deleted subfleet takes its aircraft with it.
     *
     * @return Builder<FleetAssignment> selects only the owner's id
     */
    public function ownersEmptied(FleetOwner $owner, FleetSelection $deleted): Builder
    {
        $owners = fn (Builder $subfleets, Builder $aircraft): Builder => $this->accepting->entries($subfleets, $aircraft)
            ->select($owner->value)
            ->whereNotNull($owner->value);

        $losing = $owners(
            Subfleet::query()->whereIntegerInRaw('id', $deleted->subfleetIds),
            Aircraft::query()->where(fn (Builder $gone): Builder => $gone
                ->whereIntegerInRaw('id', $deleted->aircraftIds)
                ->orWhereIntegerInRaw('subfleet_id', $deleted->subfleetIds)),
        );
        $keeping = $owners(
            Subfleet::query()->whereIntegerNotInRaw('id', $deleted->subfleetIds),
            Aircraft::query()
                ->whereIntegerNotInRaw('id', $deleted->aircraftIds)
                ->whereIntegerNotInRaw('subfleet_id', $deleted->subfleetIds),
        );

        return $losing->whereNotIn($owner->value, $keeping);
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
