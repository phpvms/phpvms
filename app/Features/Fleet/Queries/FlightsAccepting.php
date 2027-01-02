<?php

declare(strict_types=1);

namespace App\Features\Fleet\Queries;

use App\Models\Aircraft;
use App\Models\FleetAssignment;
use App\Models\FleetGroup;
use App\Models\Flight;
use App\Models\Subfleet;
use Illuminate\Database\Eloquent\Builder;

/**
 * Finds the flights whose list accepts something: FleetResolver's rules the
 * other way round, in SQL. The two must agree on every flight.
 */
final class FlightsAccepting
{
    /**
     * Keep the flights whose list accepts any of these. The list is the
     * flight's own, else its bundle's. Flights without a list never match.
     *
     * @param  Builder<Flight>        $flights
     * @param  Builder<Subfleet>      $subfleets matches where the whole subfleet is listed
     * @param  Builder<Aircraft>|null $aircraft  matches where a single aircraft is listed,
     *                                           by default any aircraft of those subfleets
     * @return Builder<Flight>
     */
    public function apply(Builder $flights, Builder $subfleets, ?Builder $aircraft = null): Builder
    {
        $aircraft ??= Aircraft::query()->whereIn('subfleet_id', $this->ids($subfleets));
        $matching = $this->entries($subfleets, $aircraft);
        $live = $this->entries(Subfleet::query(), Aircraft::query());

        return $flights->where(fn (Builder $either): Builder => $either
            ->whereIn($either->qualifyColumn('id'), $this->flightsListing($matching))
            ->orWhere(fn (Builder $inheriting): Builder => $inheriting
                ->whereIn($inheriting->qualifyColumn('bundle_id'), $this->bundlesListing($matching))
                ->whereNotIn($inheriting->qualifyColumn('id'), $this->flightsListing($live))));
    }

    /**
     * Keep the flights that use the fallback, because neither they nor their
     * bundle have a live entry.
     *
     * @param  Builder<Flight> $flights
     * @return Builder<Flight>
     */
    public function applyOpen(Builder $flights): Builder
    {
        $live = $this->entries(Subfleet::query(), Aircraft::query());

        return $flights
            ->whereNotIn($flights->qualifyColumn('id'), $this->flightsListing($live))
            ->where(fn (Builder $bundle): Builder => $bundle
                ->whereNull($bundle->qualifyColumn('bundle_id'))
                ->orWhereNotIn($bundle->qualifyColumn('bundle_id'), $this->bundlesListing($live)));
    }

    /**
     * The ids of the flights with one of these entries on their own list.
     *
     * PostgreSQL only hashes a list it reads once and expects to fit in memory.
     * Otherwise it searches again for each flight, which takes seconds. Hence
     * no `exists` per flight, and one row per owner instead of one per entry.
     *
     * @param  Builder<FleetAssignment> $entries
     * @return Builder<Flight>
     */
    private function flightsListing(Builder $entries): Builder
    {
        // Deleted flights too: leaving them out is up to the outer query.
        return Flight::withTrashed()
            ->select('flights.id')
            ->whereExists($entries->clone()->whereColumn('fleet_assignments.flight_id', 'flights.id'));
    }

    /**
     * The ids of the bundles with one of these entries.
     *
     * @param  Builder<FleetAssignment> $entries
     * @return Builder<FleetAssignment>
     */
    private function bundlesListing(Builder $entries): Builder
    {
        // Every other kind of owner leaves this column null.
        return $entries->clone()
            ->select('fleet_assignments.bundle_id')
            ->whereNotNull('fleet_assignments.bundle_id')
            ->distinct();
    }

    /**
     * The entries that name one of these, themselves or through a group. Soft
     * deletes keep dead ones out, and an aircraft also needs a live subfleet.
     * They belong to flights, bundles and groups alike.
     *
     * @param  Builder<Subfleet>        $subfleets
     * @param  Builder<Aircraft>        $aircraft
     * @return Builder<FleetAssignment>
     */
    public function entries(Builder $subfleets, Builder $aircraft): Builder
    {
        $naming = fn (Builder $entries): Builder => $entries
            ->whereIn('fleet_assignments.subfleet_id', $this->ids($subfleets))
            ->orWhereIn('fleet_assignments.aircraft_id', $this->ids($aircraft)->whereHas('subfleet'));

        // Starting from the few groups, so the database need not read every
        // flight's entries to find theirs.
        $groups = FleetAssignment::query()
            ->select('fleet_assignments.owner_group_id')
            ->whereIn('fleet_assignments.owner_group_id', FleetGroup::query()->select('id'))
            ->where($naming);

        return FleetAssignment::query()->where(fn (Builder $entries): Builder => $naming($entries)
            ->orWhereIn('fleet_assignments.group_id', $groups));
    }

    /**
     * @template TModel of Subfleet|Aircraft
     *
     * @param  Builder<TModel> $models
     * @return Builder<TModel>
     */
    private function ids(Builder $models): Builder
    {
        return $models->clone()->select($models->qualifyColumn('id'));
    }
}
