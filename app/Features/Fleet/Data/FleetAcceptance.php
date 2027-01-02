<?php

declare(strict_types=1);

namespace App\Features\Fleet\Data;

use App\Features\Fleet\Enums\FleetSource;
use App\Models\Aircraft;
use App\Models\Subfleet;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * What a flight or bundle accepts, before any limit on the pilot or on the
 * aircraft's status. Groups are already expanded.
 */
final readonly class FleetAcceptance
{
    /**
     * @param list<int>       $subfleetIds whole subfleets
     * @param array<int, int> $aircraft    individual aircraft id => its subfleet id,
     *                                     excluding aircraft whose whole subfleet is listed
     * @param int|null        $airlineId   the airline the fallback is limited to, null for every airline
     */
    public function __construct(
        public FleetSource $source,
        public array $subfleetIds = [],
        public array $aircraft = [],
        public ?int $airlineId = null,
    ) {}

    /**
     * Whether no list applies, which leaves the airline's or the whole fleet.
     */
    public function isOpen(): bool
    {
        return $this->source === FleetSource::Fallback;
    }

    /**
     * The subfleets a list shows, for all or some of their aircraft. Empty for
     * the fallback, which names none.
     *
     * @return list<int>
     */
    public function shownSubfleetIds(): array
    {
        $ids = array_unique([...$this->subfleetIds, ...array_values($this->aircraft)]);
        sort($ids);

        return $ids;
    }

    /**
     * Whether only some aircraft of the subfleet are accepted.
     */
    public function isPartial(int $subfleetId): bool
    {
        return in_array($subfleetId, $this->aircraft, true)
            && !in_array($subfleetId, $this->subfleetIds, true);
    }

    /**
     * The registrations accepted of each partial subfleet, by subfleet id. Runs
     * a query when there are any.
     *
     * @return array<int, list<string>>
     */
    public function partialRegistrations(): array
    {
        if ($this->aircraft === []) {
            return [];
        }

        return Aircraft::query()
            ->whereIntegerInRaw('id', array_keys($this->aircraft))
            ->orderBy('registration')
            ->get(['id', 'subfleet_id', 'registration'])
            ->filter(fn (Aircraft $aircraft): bool => $this->isPartial($aircraft->subfleet_id))
            ->groupBy('subfleet_id')
            ->map(fn (Collection $aircraft): array => $aircraft->pluck('registration')->all())
            ->all();
    }

    public function accepts(Aircraft $aircraft): bool
    {
        if ($this->isOpen()) {
            return $this->airlineId === null || $aircraft->subfleet?->airline_id === $this->airlineId;
        }

        return isset($this->aircraft[$aircraft->id])
            || in_array($aircraft->subfleet_id, $this->subfleetIds, true);
    }

    /**
     * The subfleet's loaded aircraft that are accepted, in a list of its own.
     * The fallback returns them all, as the subfleet was chosen without a list.
     *
     * @param  int|null                  $bookedId an aircraft to keep although it is not accepted, because a bid holds it
     * @return Collection<int, Aircraft>
     */
    public function aircraftOf(Subfleet $subfleet, ?int $bookedId = null): Collection
    {
        if ($this->isOpen() || in_array($subfleet->id, $this->subfleetIds, true)) {
            return $subfleet->aircraft->values();
        }

        return $subfleet->aircraft
            ->filter(fn (Aircraft $aircraft): bool => $aircraft->id === $bookedId || $this->accepts($aircraft))
            ->values();
    }

    /**
     * @param  Builder<Aircraft> $query
     * @return Builder<Aircraft>
     */
    public function constrainAircraft(Builder $query): Builder
    {
        if ($this->isOpen()) {
            return $this->airlineId === null
                ? $query
                : $query->whereHas('subfleet', fn (Builder $subfleet): Builder => $subfleet->where('airline_id', $this->airlineId));
        }

        return $query->where(fn (Builder $accepted): Builder => $accepted
            ->whereIntegerInRaw($accepted->qualifyColumn('subfleet_id'), $this->subfleetIds)
            ->orWhereIntegerInRaw($accepted->qualifyColumn('id'), array_keys($this->aircraft)));
    }

    /**
     * @param  Builder<Subfleet> $query
     * @return Builder<Subfleet>
     */
    public function constrainSubfleets(Builder $query): Builder
    {
        if ($this->isOpen()) {
            return $this->airlineId === null
                ? $query
                : $query->where($query->qualifyColumn('airline_id'), $this->airlineId);
        }

        return $query->whereKey($this->shownSubfleetIds());
    }
}
