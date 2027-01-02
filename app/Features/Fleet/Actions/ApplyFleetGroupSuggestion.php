<?php

declare(strict_types=1);

namespace App\Features\Fleet\Actions;

use App\Features\Fleet\Data\FleetSelection;
use App\Features\Fleet\Enums\FleetAssignMode;
use App\Features\Fleet\Enums\FleetOwner;
use App\Features\Fleet\Exceptions\FleetGroupChanged;
use App\Features\Fleet\Queries\StoredFleetLists;
use App\Models\FleetAssignment;
use App\Models\FleetGroup;
use App\Models\Flight;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Makes every flight whose whole list is these contents use one group instead,
 * which leaves what they accept unchanged.
 */
final readonly class ApplyFleetGroupSuggestion
{
    /**
     * SQLite before 3.32 binds 999 values.
     */
    private const int CHUNK = 400;

    public function __construct(
        private AssignFleet $assignFleet,
        private StoredFleetLists $lists,
    ) {}

    /**
     * @param  string $name of the new group, ignored when an existing one is used
     * @return int    how many flights were converted; no group is created for none
     *
     * @throws FleetGroupChanged                  when the existing group no longer holds exactly these contents
     * @throws UniqueConstraintViolationException when the name is taken
     */
    public function handle(FleetSelection $contents, string $name, ?int $existingGroupId): int
    {
        return DB::transaction(function () use ($contents, $name, $existingGroupId): int {
            if ($existingGroupId !== null) {
                $this->lockUnchanged($existingGroupId, $contents);
            }

            $flightIds = $this->lockMatchingFlights($contents);

            if ($flightIds === []) {
                return 0;
            }

            $groupId = $existingGroupId ?? $this->create($name, $contents);
            $this->assignFleet->handle(FleetOwner::Flight, $flightIds, new FleetSelection(groupIds: [$groupId]), FleetAssignMode::Replace);

            return count($flightIds);
        });
    }

    private function create(string $name, FleetSelection $contents): int
    {
        $group = FleetGroup::query()->create(['name' => $name]);
        $this->assignFleet->handle(FleetOwner::Group, [$group->id], $contents, FleetAssignMode::Add);

        return $group->id;
    }

    /**
     * Locking the group stops entries being added, locking its entries stops
     * them being removed. The same goes for the flights below.
     */
    private function lockUnchanged(int $groupId, FleetSelection $contents): void
    {
        FleetGroup::query()->whereKey($groupId)->lockForUpdate()->first();

        $stored = iterator_to_array($this->lists->read(
            FleetOwner::Group,
            FleetAssignment::query()->where('owner_group_id', $groupId)->lockForUpdate(),
        ));

        if (Arr::first($stored)?->signature() !== $contents->signature()) {
            throw new FleetGroupChanged("Fleet group {$groupId} no longer holds the suggested contents.");
        }
    }

    /**
     * @return list<string>
     */
    private function lockMatchingFlights(FleetSelection $contents): array
    {
        if ($contents->isEmpty()) {
            return [];
        }

        // Any one entry narrows the search; the whole list is compared below.
        $entry = FleetAssignment::query()->select('flight_id')->whereNotNull('flight_id');
        $contents->subfleetIds !== []
            ? $entry->where('subfleet_id', Arr::first($contents->subfleetIds))
            : $entry->where('aircraft_id', Arr::first($contents->aircraftIds));

        $signature = $contents->signature();
        $matching = [];

        Flight::query()
            ->select('id')
            ->whereIn('id', $entry)
            ->lockForUpdate()
            ->toBase()
            ->chunkById(self::CHUNK, function (Collection $flights) use ($signature, &$matching): void {
                $entries = FleetAssignment::query()->whereIn('flight_id', $flights->pluck('id'))->lockForUpdate();

                foreach ($this->lists->read(FleetOwner::Flight, $entries) as $flightId => $list) {
                    if ($list->signature() === $signature) {
                        $matching[] = (string) $flightId;
                    }
                }
            });

        return $matching;
    }
}
