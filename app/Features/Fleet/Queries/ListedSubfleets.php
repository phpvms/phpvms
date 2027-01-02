<?php

declare(strict_types=1);

namespace App\Features\Fleet\Queries;

use App\Features\Fleet\Data\FleetAcceptance;
use App\Models\Flight;
use App\Models\Subfleet;

/**
 * Loads what the flights on a page accept, for display. Unlike the
 * withAccessibleSubfleets scope it leaves out no subfleet the pilot may not
 * fly, so that a restricted flight never looks open to any.
 */
final readonly class ListedSubfleets
{
    public function __construct(private FleetResolver $fleets) {}

    /**
     * Put on each flight's `subfleets` those its list shows, for all or some of
     * their aircraft. A flight that falls back gets none.
     *
     * @param iterable<Flight> $flights
     */
    public function load(iterable $flights): void
    {
        $accepted = $this->fleets->forFlights($flights);

        $subfleets = Subfleet::query()
            ->with('airline')
            ->orderBy('id')
            ->findMany(collect($accepted)->flatMap(fn (FleetAcceptance $acceptance): array => $acceptance->shownSubfleetIds())->unique());

        foreach ($flights as $flight) {
            $flight->setRelation('subfleets', $subfleets->only($accepted[(string) $flight->id]->shownSubfleetIds())->values());
        }
    }
}
