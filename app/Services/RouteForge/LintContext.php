<?php

declare(strict_types=1);

namespace App\Services\RouteForge;

use App\Enums\FlightType;
use App\Models\Airline;
use App\Models\Airport;
use App\Models\Event;
use App\Models\FlightBundle;
use App\Models\Subfleet;
use Illuminate\Support\Collection;

/**
 * Immutable input bundle for a single lint run.
 *
 * Materialized once by the lint endpoint controller (or the commit handler)
 * and passed by reference to every rule's check() method. Rules MUST treat
 * this object as read-only; mutating any collection or model in place breaks
 * the parallel-rule semantics the LintRunner assumes.
 *
 * Row shape is the `LintRow` value object — each entry exposes typed
 * accessors (`$row->flightNumber`, `$row->routeCode`, ...) and the
 * untyped escape-hatch `$row->raw` array carrying the original payload
 * (used by `StrictDuplicateKey::forRow($row->raw, ...)` to avoid changing
 * the key VO's array-input signature for this change).
 */
final readonly class LintContext
{
    /**
     * @param list<LintRow>             $rows              Generated/edited rows for the batch.
     * @param Collection<int, Subfleet> $selectedSubfleets Eager-loaded with `aircraft` and `fares`.
     * @param array<string, mixed>      $airlineStats      Snapshot of airline stats from
     *                                                     /airline-stats endpoint:
     *                                                     [
     *                                                     'existing_active_flights_count' => int,
     *                                                     'hub_airports'                  => list<string>,
     *                                                     'home_airport'                  => string|null,
     *                                                     ]
     */
    public function __construct(
        public FlightBundle $bundle,
        public array $rows,
        public Collection $selectedSubfleets,
        public Airline $airline,
        public ?Event $event,
        public array $airlineStats,
        public ?FlightType $flightType = null,
    ) {}

    /**
     * The ICAO to print in a message for a row's airport id.
     */
    public function airportCode(string $id): string
    {
        // One query for the whole batch, however many messages there are.
        $icaos = once(fn () => Airport::withTrashed()
            ->whereKey([...array_column($this->rows, 'dptAirportId'), ...array_column($this->rows, 'arrAirportId')])
            ->pluck('icao', 'id'));

        return $icaos[$id] ?? $id;
    }

    /**
     * Convenience accessor for the batch-wide row count.
     */
    public function rowCount(): int
    {
        return count($this->rows);
    }

    /**
     * Distinct non-null `airline_id` values across the batch rows. Used by
     * duplicate-detection rules to scope their bulk-query `whereIn` clauses.
     *
     * @return list<int>
     */
    public function uniqueAirlineIds(): array
    {
        $ids = [];
        foreach ($this->rows as $row) {
            if ($row->airlineId !== null) {
                $ids[$row->airlineId] = true;
            }
        }

        return array_keys($ids);
    }

    /**
     * Distinct non-null `flight_number` values across the batch rows.
     *
     * @return list<int>
     */
    public function uniqueFlightNumbers(): array
    {
        $nums = [];
        foreach ($this->rows as $row) {
            if ($row->flightNumber !== null) {
                $nums[$row->flightNumber] = true;
            }
        }

        return array_keys($nums);
    }
}
