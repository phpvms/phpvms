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

        return $flights->where(fn (Builder $either): Builder => $either
            ->whereIn($either->qualifyColumn('id'), $this->owners($matching, 'flight_id'))
            ->orWhere(fn (Builder $inheriting): Builder => $inheriting
                ->whereIn($inheriting->qualifyColumn('bundle_id'), $this->owners($matching, 'bundle_id'))
                ->whereNotIn($inheriting->qualifyColumn('id'), $this->withOwnList())));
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
            ->whereNotIn($flights->qualifyColumn('id'), $this->withOwnList())
            ->where(fn (Builder $bundle): Builder => $bundle
                ->whereNull($bundle->qualifyColumn('bundle_id'))
                ->orWhereNotIn($bundle->qualifyColumn('bundle_id'), $this->owners($live, 'bundle_id')));
    }

    /**
     * The ids of the flights with a live entry of their own. A list and not a
     * `not exists` per flight: beside an `or`, PostgreSQL prices that at
     * millions and spends seconds JIT-compiling it.
     *
     * @return Builder<Flight>
     */
    private function withOwnList(): Builder
    {
        // Deleted flights too: leaving them out is up to the outer query.
        return Flight::withTrashed()
            ->select('flights.id')
            ->whereExists($this->entries(Subfleet::query(), Aircraft::query())
                ->whereColumn('fleet_assignments.flight_id', 'flights.id'));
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
     * @param  Builder<FleetAssignment> $entries
     * @return Builder<FleetAssignment>
     */
    private function owners(Builder $entries, string $owner): Builder
    {
        // Every other kind of owner leaves this column null.
        return $entries->clone()
            ->select('fleet_assignments.'.$owner)
            ->whereNotNull('fleet_assignments.'.$owner);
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
