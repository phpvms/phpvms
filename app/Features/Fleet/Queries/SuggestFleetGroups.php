<?php

declare(strict_types=1);

namespace App\Features\Fleet\Queries;

use App\Features\Fleet\Data\FleetGroupSuggestion;
use App\Features\Fleet\Data\FleetSelection;
use App\Features\Fleet\Enums\FleetOwner;
use App\Models\FleetAssignment;
use App\Models\Flight;
use App\Models\Subfleet;
use Illuminate\Support\Collection;

/**
 * Finds flights that repeat the same list, entry for entry. Only reads.
 */
final readonly class SuggestFleetGroups
{
    private const int MIN_ENTRIES = 2;

    private const int MIN_FLIGHTS = 3;

    public function __construct(private StoredFleetLists $lists) {}

    /**
     * @param  array<string, int>|null               $repeated part of repeatedLists(), to load fewer; all of it by default
     * @return Collection<int, FleetGroupSuggestion> most flights first
     */
    public function handle(?array $repeated = null): Collection
    {
        $counts = $repeated ?? $this->repeatedLists();

        if ($counts === []) {
            return collect();
        }

        $groups = $this->groupsHolding($counts);
        $contents = array_map(FleetSelection::fromSignature(...), array_combine(array_keys($counts), array_keys($counts)));
        $homes = $this->homeAirports($contents);

        return collect($contents)
            ->map(fn (FleetSelection $list, string $signature): FleetGroupSuggestion => new FleetGroupSuggestion(
                $signature,
                $list,
                $counts[$signature],
                $this->suggestedName($list, $homes),
                $groups[$signature] ?? null,
            ))
            ->values();
    }

    /**
     * @return array<string, int> signature => number of flights, most first
     */
    public function repeatedLists(): array
    {
        $counts = [];
        $ofFlights = FleetAssignment::query()->whereIn('flight_id', Flight::query()->select('id'));

        foreach ($this->lists->read(FleetOwner::Flight, $ofFlights) as $list) {
            if ($list->groupIds === [] && count($list->subfleetIds) + count($list->aircraftIds) >= self::MIN_ENTRIES) {
                $signature = $list->signature();
                $counts[$signature] = ($counts[$signature] ?? 0) + 1;
            }
        }

        $counts = array_filter($counts, fn (int $flights): bool => $flights >= self::MIN_FLIGHTS);
        arsort($counts);

        return $counts;
    }

    /**
     * @param  array<string, int> $counts
     * @return array<string, int> signature => id of the oldest group with these contents
     */
    private function groupsHolding(array $counts): array
    {
        $groups = [];

        foreach ($this->lists->read(FleetOwner::Group, FleetAssignment::query()) as $groupId => $list) {
            $signature = $list->signature();

            if (isset($counts[$signature])) {
                $groups[$signature] ??= (int) $groupId;
            }
        }

        return $groups;
    }

    /**
     * @param  array<string, FleetSelection> $contents
     * @return Collection<int, Subfleet>     keyed by id
     */
    private function homeAirports(array $contents): Collection
    {
        return Subfleet::withTrashed()
            ->with('home')
            ->whereIntegerInRaw('id', array_unique(array_merge(...array_column($contents, 'subfleetIds'))))
            ->get(['id', 'hub_id'])
            ->keyBy('id');
    }

    /**
     * Named after the home airport all members share. Lists with individual
     * aircraft get no name.
     *
     * @param Collection<int, Subfleet> $subfleets
     */
    private function suggestedName(FleetSelection $list, Collection $subfleets): ?string
    {
        $members = $subfleets->only($list->subfleetIds);
        $home = $members->first()?->home;

        if ($home === null || $list->aircraftIds !== [] || $members->pluck('hub_id')->unique()->count() > 1) {
            return null;
        }

        return __('filament.fleet_groups.find.suggested_name', ['airport' => $home->name]);
    }
}
