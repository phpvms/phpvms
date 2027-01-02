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
     * Whether aircraft of the subfleet are listed one by one, without the whole
     * subfleet. They may still be all it has: see partialRegistrations().
     */
    public function isPartial(int $subfleetId): bool
    {
        return in_array($subfleetId, $this->aircraft, true)
            && !in_array($subfleetId, $this->subfleetIds, true);
    }

    /**
     * The registrations accepted of each subfleet that also has aircraft which
     * are not, by subfleet id. Takes two queries at most.
     *
     * @return array<int, list<string>>
     */
    public function partialRegistrations(): array
    {
        $accepted = array_filter($this->aircraft, $this->isPartial(...));

        if ($accepted === []) {
            return [];
        }

        $listed = array_count_values($accepted);
        $incomplete = Aircraft::query()
            ->whereIntegerInRaw('subfleet_id', array_keys($listed))
            ->groupBy('subfleet_id')
            ->selectRaw('subfleet_id, count(*) as total')
            ->toBase()
            ->pluck('total', 'subfleet_id')
            ->filter(fn (int|string $total, int $subfleetId): bool => (int) $total > $listed[$subfleetId]);

        if ($incomplete->isEmpty()) {
            return [];
        }

        return Aircraft::query()
            ->whereIntegerInRaw('id', array_keys($accepted))
            ->whereIntegerInRaw('subfleet_id', $incomplete->keys())
            ->orderBy('registration')
            ->get(['id', 'subfleet_id', 'registration'])
            ->groupBy('subfleet_id')
            ->map(fn (Collection $aircraft): array => $aircraft->pluck('registration')->all())
            ->all();
    }

    public function accepts(Aircraft $aircraft): bool
    {
        if ($this->isOpen()) {
            return $aircraft->subfleet !== null && $this->acceptsWhole($aircraft->subfleet);
        }

        return isset($this->aircraft[$aircraft->id])
            || in_array($aircraft->subfleet_id, $this->subfleetIds, true);
    }

    /**
     * The subfleet's loaded aircraft that are accepted, in a list of its own.
     *
     * @param  int|null                  $bookedId an aircraft to keep although it is not accepted, because a bid holds it
     * @return Collection<int, Aircraft>
     */
    public function aircraftOf(Subfleet $subfleet, ?int $bookedId = null): Collection
    {
        if ($this->acceptsWhole($subfleet)) {
            return $subfleet->aircraft->values();
        }

        return $subfleet->aircraft
            ->filter(fn (Aircraft $aircraft): bool => $aircraft->id === $bookedId || isset($this->aircraft[$aircraft->id]))
            ->values();
    }

    private function acceptsWhole(Subfleet $subfleet): bool
    {
        return $this->isOpen()
            ? $this->airlineId === null || $subfleet->airline_id === $this->airlineId
            : in_array($subfleet->id, $this->subfleetIds, true);
    }

    /**
     * @param  Builder<Aircraft> $query
     * @return Builder<Aircraft>
     */
    public function constrainAircraft(Builder $query): Builder
    {
        if ($this->isOpen()) {
            // Of a live subfleet, like the aircraft of a list.
            return $query->whereHas('subfleet', fn (Builder $subfleet): Builder => $subfleet
                ->when($this->airlineId !== null, fn (Builder $owned): Builder => $owned->where('airline_id', $this->airlineId)));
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
