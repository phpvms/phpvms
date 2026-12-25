<?php

declare(strict_types=1);

namespace App\Queries;

use App\Http\Requests\SearchFlightsRequest;
use App\Models\Flight;
use App\Services\AirportService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Builds the Eloquent query for Flight list/search endpoints.
 *
 * Replicates behavior previously driven by FlightRepository::searchCriteria
 * + WhereCriteria + RequestCriteria. Mirrors the shape of PirepSearchQuery
 * and UserSearchQuery: one public build() method returning a Builder, with
 * private apply* helpers per concern. Caller decides ->paginate() vs ->get()
 * and adds with[] / extra ->where filters as needed.
 */
class FlightSearchQuery
{
    private const array FIELD_SEARCH = [
        'arr_airport_id' => 'exact',
        'callsign'       => 'exact',
        'distance'       => 'exact',
        'dpt_airport_id' => 'exact',
        'flight_time'    => 'exact',
        'flight_type'    => 'exact',
        'flight_number'  => 'like',
        'route_code'     => 'like',
        'route_leg'      => 'like',
        'route'          => 'like',
        'notes'          => 'like',
    ];

    private function likeOperator(): string
    {
        return DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
    }

    /**
     * @var list<string>
     */
    private const array FREE_TEXT_COLUMNS = [
        'flight_number',
        'route_code',
        'callsign',
        'dpt_airport_id',
        'arr_airport_id',
        'route',
        'notes',
    ];

    /**
     * @return Builder<Flight>
     */
    public function build(SearchFlightsRequest $request, bool $onlyActive = true): Builder
    {
        $query = Flight::query();

        if ($onlyActive) {
            $query->where('visible', true);
        }

        // A pilot can always look up a flight they hold a bid on.
        $query->scheduledToday($request->filled('flight_id') ? $request->user() : null);

        $this->applySearch($query, $request);
        $this->applyExactFilters($query, $request);
        $this->applyAirportFilters($query, $request);
        $this->applyRangeFilters($query, $request);
        $this->applyRelationFilters($query, $request);
        $this->applyOrdering($query, $request);

        return $query;
    }

    private function applySearch(Builder $query, SearchFlightsRequest $request): void
    {
        $search = trim((string) $request->input('search', ''));
        if ($search === '') {
            return;
        }

        $like = $this->likeOperator();

        if (str_contains($search, ':')) {
            $clauses = [];
            foreach (explode(';', $search) as $pair) {
                if (trim($pair) === '') {
                    continue;
                }

                [$field, $value] = array_pad(explode(':', $pair, 2), 2, '');
                $field = trim($field);
                $value = trim($value);
                if ($field === '') {
                    continue;
                }

                if ($value === '') {
                    continue;
                }

                if (!array_key_exists($field, self::FIELD_SEARCH)) {
                    continue;
                }

                $clauses[] = [$field, $value, self::FIELD_SEARCH[$field]];
            }

            if ($clauses !== []) {
                $query->where(function (Builder $q) use ($clauses, $like): void {
                    foreach ($clauses as [$field, $value, $mode]) {
                        if ($mode === 'like') {
                            $q->orWhere($field, $like, '%'.$value.'%');
                        } elseif (str_ends_with((string) $field, '_airport_id')) {
                            $q->orWhereIn($field, $this->airportIds($value));
                        } else {
                            $q->orWhere($field, '=', $value);
                        }
                    }
                });

                return;
            }
        }

        $query->where(function (Builder $q) use ($search, $like): void {
            foreach (self::FREE_TEXT_COLUMNS as $column) {
                $q->orWhere($column, $like, '%'.$search.'%');
            }
        });
    }

    /**
     * @param Builder<Flight> $query
     */
    private function applyExactFilters(Builder $query, SearchFlightsRequest $request): void
    {
        $query
            ->when($request->filled('flight_id'), fn (Builder $q) => $q->where('id', $request->input('flight_id')))
            ->when($request->filled('airline_id'), fn (Builder $q) => $q->forAirline((int) $request->input('airline_id')))
            ->when($request->filled('flight_number'), fn (Builder $q) => $q->where('flight_number', $request->input('flight_number')))
            ->when($request->filled('callsign'), fn (Builder $q) => $q->where('callsign', $request->input('callsign')))
            ->when($request->filled('route_code'), fn (Builder $q) => $q->where('route_code', $request->input('route_code')));

        // flight_type='0' is treated as "no filter" by legacy code.
        if ($request->filled('flight_type') && $request->input('flight_type') !== '0') {
            $query->withFlightType((string) $request->input('flight_type'));
        }
    }

    /**
     * @param Builder<Flight> $query
     */
    private function applyAirportFilters(Builder $query, SearchFlightsRequest $request): void
    {
        // dpt_airport_id may be an id or an ICAO and is passed on as given;
        // dep_icao is a code, so it is uppercased first. Both then match the
        // value itself or the id of the airport it names (airportIds()), so a
        // catalog airport is found by its id or its ICAO.
        $departure = $request->filled('dpt_airport_id')
            ? $request->input('dpt_airport_id')
            : strtoupper((string) $request->input('dep_icao'));
        if (filled($departure)) {
            $query->whereIn('dpt_airport_id', $this->airportIds((string) $departure));
        }

        // Same as above: arr_airport_id as given, arr_icao uppercased; both
        // match the value or the id of the airport it names.
        $arrival = $request->filled('arr_airport_id')
            ? $request->input('arr_airport_id')
            : strtoupper((string) $request->input('arr_icao'));
        if (filled($arrival)) {
            $query->whereIn('arr_airport_id', $this->airportIds((string) $arrival));
        }
    }

    /**
     * The value as given plus the id of the airport it names. The API returns
     * airport ICAOs, and a catalog airport's id is not its ICAO (VHHH can be
     * `okXYmcTgaLmK`), so a client that searches with a returned value still
     * finds the flight.
     *
     * @return list<string>
     */
    private function airportIds(string $value): array
    {
        $id = app(AirportService::class)->findAirport($value)->id ?? null;

        return array_values(array_unique(array_filter([$value, $id])));
    }

    /**
     * @param Builder<Flight> $query
     */
    private function applyRangeFilters(Builder $query, SearchFlightsRequest $request): void
    {
        $query
            ->when($request->filled('dgt'), fn (Builder $q) => $q->distanceAtLeast((int) $request->input('dgt')))
            ->when($request->filled('dlt'), fn (Builder $q) => $q->distanceAtMost((int) $request->input('dlt')))
            ->when($request->filled('tgt'), fn (Builder $q) => $q->flightTimeAtLeast((int) $request->input('tgt')))
            ->when($request->filled('tlt'), fn (Builder $q) => $q->flightTimeAtMost((int) $request->input('tlt')));
    }

    /**
     * @param Builder<Flight> $query
     */
    private function applyRelationFilters(Builder $query, SearchFlightsRequest $request): void
    {
        $query
            ->when($request->filled('subfleet_id'), fn (Builder $q) => $q->withSubfleet((int) $request->input('subfleet_id')))
            ->when($request->filled('type_rating_id'), fn (Builder $q) => $q->forTypeRating((int) $request->input('type_rating_id')))
            ->when($request->filled('icao_type'), fn (Builder $q) => $q->withIcaoType((string) $request->input('icao_type')));
    }

    /**
     * @param Builder<Flight> $query
     */
    private function applyOrdering(Builder $query, SearchFlightsRequest $request): void
    {
        $orderBy = $request->input('orderBy');
        if (!$orderBy) {
            $query->orderBy('flight_number', 'asc');

            return;
        }

        $columns = $this->splitDelimitedValues((string) $orderBy);
        $directions = $this->splitDelimitedValues(strtolower((string) $request->input('sortedBy', 'asc')));

        foreach ($columns as $index => $column) {
            $direction = $directions[$index] ?? $directions[0] ?? 'asc';
            if (!in_array($direction, ['asc', 'desc'], true)) {
                $direction = 'asc';
            }

            $query->orderBy($column, $direction);
        }
    }

    /**
     * @return list<string>
     */
    private function splitDelimitedValues(string $value): array
    {
        return array_map(
            trim(...),
            explode(';', $value)
        );
    }
}
