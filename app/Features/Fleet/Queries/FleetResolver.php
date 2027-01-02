<?php

declare(strict_types=1);

namespace App\Features\Fleet\Queries;

use App\Features\Fleet\Data\FleetAcceptance;
use App\Features\Fleet\Enums\FleetSource;
use App\Models\FleetAssignment;
use App\Models\Flight;
use App\Models\FlightBundle;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Collection;
use LogicException;
use stdClass;

/**
 * Decides what flights and bundles accept: the flight's own list, else its
 * bundle's, else the fallback. See Flight::accessibleSubfleetsFor().
 */
final class FleetResolver
{
    public function forFlight(Flight $flight): FleetAcceptance
    {
        return $this->forFlights([$flight])[(string) $flight->id];
    }

    /**
     * Takes two queries at most, whatever the number of flights or groups.
     *
     * @param  iterable<Flight>               $flights
     * @return array<string, FleetAcceptance> keyed by flight id
     *
     * @throws LogicException when a flight was hydrated without `bundle_id`
     */
    public function forFlights(iterable $flights): array
    {
        $flights = collect($flights);

        foreach ($flights as $flight) {
            // A partially-hydrated model (Flight::select('id')->first()) has a
            // null bundle_id, which would skip its bundle's list and silently
            // WIDEN the result to the whole fleet. Fail loudly instead.
            if ($flight->exists && !array_key_exists('bundle_id', $flight->getAttributes())) {
                throw new LogicException('Resolving a fleet requires bundle_id; this Flight was hydrated without it.');
            }
        }

        $entries = $this->liveEntries($flights->pluck('id')->all(), $flights->pluck('bundle_id')->all());
        $ofFlights = $entries->whereNotNull('flight_id')->groupBy('flight_id');
        $ofBundles = $entries->whereNotNull('bundle_id')->groupBy('bundle_id')
            ->map(fn (Collection $list): FleetAcceptance => $this->accept(FleetSource::Bundle, $list));

        $companyOnly = (bool) setting('operations.only_company_aircraft', false);
        $resolved = [];

        foreach ($flights as $flight) {
            $own = $ofFlights->get((string) $flight->id);

            $resolved[(string) $flight->id] = match (true) {
                $own !== null => $this->accept(FleetSource::Flight, $own),
                // The cast keeps a flight with no airline closed: 0 matches
                // none, where null would lift the limit.
                default => $ofBundles->get((string) $flight->bundle_id)
                    ?? new FleetAcceptance(FleetSource::Fallback, airlineId: $companyOnly ? (int) $flight->airline_id : null),
            };
        }

        return $resolved;
    }

    /**
     * What the bundle's own list accepts. Without one it is the fallback with
     * no airline, because that limit depends on each flight.
     */
    public function forBundle(FlightBundle $bundle): FleetAcceptance
    {
        $entries = $this->liveEntries([], [$bundle->id]);

        return $entries->isEmpty()
            ? new FleetAcceptance(FleetSource::Fallback)
            : $this->accept(FleetSource::Bundle, $entries);
    }

    /**
     * @param Collection<int, stdClass> $entries
     */
    private function accept(FleetSource $source, Collection $entries): FleetAcceptance
    {
        $subfleetIds = $entries->pluck('live_subfleet_id')->filter()->unique()->sort()->values();

        return new FleetAcceptance(
            $source,
            $subfleetIds->all(),
            $entries->whereNotNull('live_aircraft_id')
                ->pluck('aircraft_subfleet_id', 'live_aircraft_id')
                ->diff($subfleetIds)
                ->all(),
        );
    }

    /**
     * The live subfleets and aircraft on the lists of these owners, with each
     * group replaced by its contents. An owner absent from the result has no
     * live entry.
     *
     * @param  array<int, string|null>   $flightIds
     * @param  array<int, int|null>      $bundleIds
     * @return Collection<int, stdClass>
     */
    private function liveEntries(array $flightIds, array $bundleIds): Collection
    {
        // Every owner leaves the other owners' columns null, so a null id must
        // never reach the query.
        $flightIds = array_unique(array_filter($flightIds));
        $bundleIds = array_unique(array_filter($bundleIds));

        if ($flightIds === [] && $bundleIds === []) {
            return collect();
        }

        $entries = $this->entries()
            ->where(fn (Builder $owners): Builder => $owners
                ->whereIn('fleet_assignments.flight_id', $flightIds)
                ->orWhereIn('fleet_assignments.bundle_id', $bundleIds))
            ->get();

        $groupIds = $entries->pluck('group_id')->filter()->unique();

        $contents = $groupIds->isEmpty()
            ? collect()
            : $this->entries()->whereIn('fleet_assignments.owner_group_id', $groupIds)->get()->groupBy('owner_group_id');

        return $entries
            ->flatMap(fn (stdClass $entry): iterable => $entry->group_id === null
                ? [$entry]
                : $contents->get($entry->group_id, collect())->map(fn (stdClass $member): stdClass => (object) [
                    ...(array) $member,
                    'flight_id' => $entry->flight_id,
                    'bundle_id' => $entry->bundle_id,
                ]))
            ->filter(fn (stdClass $entry): bool => $entry->live_subfleet_id !== null || $entry->live_aircraft_id !== null)
            ->values();
    }

    /**
     * Soft-deleting a subfleet or aircraft leaves its assignments in place, so
     * the joins are what tells a live entry from a dead one.
     */
    private function entries(): Builder
    {
        return FleetAssignment::query()
            ->toBase()
            ->leftJoin('subfleets as listed_subfleets', fn (JoinClause $join): JoinClause => $join
                ->on('listed_subfleets.id', '=', 'fleet_assignments.subfleet_id')
                ->whereNull('listed_subfleets.deleted_at'))
            ->leftJoin('aircraft as listed_aircraft', fn (JoinClause $join): JoinClause => $join
                ->on('listed_aircraft.id', '=', 'fleet_assignments.aircraft_id')
                ->whereNull('listed_aircraft.deleted_at')
                ->whereExists(fn (Builder $subfleet): Builder => $subfleet
                    ->from('subfleets')
                    ->whereColumn('subfleets.id', 'listed_aircraft.subfleet_id')
                    ->whereNull('subfleets.deleted_at')))
            ->select([
                'fleet_assignments.flight_id',
                'fleet_assignments.bundle_id',
                'fleet_assignments.owner_group_id',
                'fleet_assignments.group_id',
                'listed_subfleets.id as live_subfleet_id',
                'listed_aircraft.id as live_aircraft_id',
                'listed_aircraft.subfleet_id as aircraft_subfleet_id',
            ]);
    }
}
