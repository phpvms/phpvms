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
            ->orWhere(fn (Builder $inheriting): Builder => $this->withoutLiveEntry($inheriting, 'flight_id', 'id')
                ->whereIn($inheriting->qualifyColumn('bundle_id'), $this->owners($matching, 'bundle_id'))));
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
        $this->withoutLiveEntry($flights, 'flight_id', 'id');

        return $this->withoutLiveEntry($flights, 'bundle_id', 'bundle_id');
    }

    /**
     * @param  Builder<Flight> $flights
     * @return Builder<Flight>
     */
    private function withoutLiveEntry(Builder $flights, string $owner, string $flightColumn): Builder
    {
        return $flights->whereNotExists(
            $this->entries(Subfleet::query(), Aircraft::query())
                ->whereColumn('fleet_assignments.'.$owner, $flights->qualifyColumn($flightColumn))
        );
    }

    /**
     * The entries that name one of these, themselves or through a group. Soft
     * deletes keep dead ones out, and an aircraft also needs a live subfleet.
     *
     * @param  Builder<Subfleet>        $subfleets
     * @param  Builder<Aircraft>        $aircraft
     * @return Builder<FleetAssignment>
     */
    private function entries(Builder $subfleets, Builder $aircraft): Builder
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
