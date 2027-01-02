<?php

declare(strict_types=1);

namespace App\Features\Fleet\Actions;

use App\Features\Fleet\Data\FleetSelection;
use App\Features\Fleet\Enums\FleetAssignMode;
use App\Features\Fleet\Enums\FleetOwner;
use App\Models\FleetAssignment;
use Generator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\LazyCollection;
use InvalidArgumentException;

/**
 * Changes what many flights, bundles or groups accept in one go.
 *
 * The ids must come from validated input. An id deleted in the meantime makes
 * the database refuse the write, except on MySQL and MariaDB, which skip it.
 */
final class AssignFleet
{
    /**
     * An insert binds two values per row, and SQLite before 3.32 takes 999.
     */
    private const int CHUNK = 400;

    /**
     * @param list<int|string> $ownerIds
     */
    public function handle(FleetOwner $owner, array $ownerIds, FleetSelection $selection, FleetAssignMode $mode): void
    {
        if ($owner === FleetOwner::Group && $selection->groupIds !== []) {
            throw new InvalidArgumentException('A fleet group cannot contain a group.');
        }

        $ownerIds = array_values(array_unique($ownerIds));
        $targets = array_filter([
            'subfleet_id' => $this->integers($selection->subfleetIds),
            'aircraft_id' => $this->integers($selection->aircraftIds),
            'group_id'    => $this->integers($selection->groupIds),
        ]);

        DB::transaction(function () use ($owner, $ownerIds, $targets, $mode): void {
            if ($mode === FleetAssignMode::Replace) {
                $this->ownedBy($owner, $ownerIds, fn (Builder $entries): mixed => $entries->delete());
            }

            if ($mode === FleetAssignMode::Remove) {
                $this->remove($owner, $ownerIds, $targets);
            } else {
                $this->add($owner, $ownerIds, $targets);
            }
        });
    }

    /**
     * @param list<int|string>         $ownerIds
     * @param array<string, list<int>> $targets
     */
    private function add(FleetOwner $owner, array $ownerIds, array $targets): void
    {
        // Lazy, because many flights times many targets do not fit in memory.
        foreach ($targets as $column => $ids) {
            LazyCollection::make(function () use ($owner, $ownerIds, $column, $ids): Generator {
                foreach ($ownerIds as $ownerId) {
                    foreach ($ids as $id) {
                        yield [$owner->value => $ownerId, $column => $id];
                    }
                }
            })
                ->chunk(self::CHUNK)
                ->each(fn (LazyCollection $rows): int => FleetAssignment::query()->insertOrIgnore($rows->values()->all()));
        }
    }

    /**
     * @param list<int|string>         $ownerIds
     * @param array<string, list<int>> $targets
     */
    private function remove(FleetOwner $owner, array $ownerIds, array $targets): void
    {
        if ($targets === []) {
            return;
        }

        $this->ownedBy($owner, $ownerIds, fn (Builder $entries): mixed => $entries
            ->where(function (Builder $query) use ($targets): void {
                foreach ($targets as $column => $ids) {
                    $query->orWhereIntegerInRaw($column, $ids);
                }
            })
            ->delete());
    }

    /**
     * @param list<int|string>                          $ownerIds
     * @param callable(Builder<FleetAssignment>): mixed $callback
     */
    private function ownedBy(FleetOwner $owner, array $ownerIds, callable $callback): void
    {
        foreach (array_chunk($ownerIds, self::CHUNK) as $chunk) {
            $callback(FleetAssignment::query()->whereIn($owner->value, $chunk));
        }
    }

    /**
     * @param  array<int|string> $ids
     * @return list<int>
     */
    private function integers(array $ids): array
    {
        return array_values(array_unique(array_map(intval(...), $ids)));
    }
}
