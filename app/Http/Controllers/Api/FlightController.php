<?php

namespace App\Http\Controllers\Api;

use App\Contracts\Controller;
use App\Enums\AircraftState;
use App\Enums\AircraftStatus;
use App\Exceptions\AssetNotFound;
use App\Features\Fleet\Data\FleetAcceptance;
use App\Features\Fleet\Queries\FleetResolver;
use App\Http\Requests\SearchFlightsRequest;
use App\Http\Resources\FlightResource;
use App\Http\Resources\NavdataResource;
use App\Http\Resources\SubfleetResource;
use App\Models\Aircraft;
use App\Models\Bid;
use App\Models\Flight;
use App\Models\SimBrief;
use App\Models\Subfleet;
use App\Models\User;
use App\Queries\FlightSearchQuery;
use App\Services\FareService;
use App\Services\FlightService;
use Exception;
use Illuminate\Contracts\Routing\ResponseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class FlightController extends Controller
{
    public function __construct(
        private readonly FareService $fareSvc,
        private readonly FlightSearchQuery $flightSearchQuery,
        private readonly FlightService $flightSvc,
    ) {}

    /**
     * Return all the flights, paginated
     */
    public function index(SearchFlightsRequest $request): AnonymousResourceCollection
    {
        return $this->search($request);
    }

    /**
     * Return a single flight.
     *
     * When the request carries the controlled `with=bid` token, the flight's
     * `subfleets` is set to just the authenticated pilot's bid aircraft
     * subfleet(s) with reconciled fares, skipping the accessible-fleet
     * expansion (the ~234-subfleet source of the slow bid briefing). No bid →
     * empty subfleets. `bid` is a server-controlled token, never a relation
     * path passed to Eloquent `->with()`. Without it, behaviour is unchanged.
     */
    public function get(string $id, Request $request): FlightResource
    {
        /** @var User $user */
        $user = Auth::user();

        /** @var Flight $flight */
        $flight = Flight::query()
            ->with([
                'airline',
                'dpt_airport',
                'arr_airport',
                'alt_airport',
                'fares',
                'field_values',
                'simbrief' => fn (Relation $query) => $query->with(['aircraft.airport', 'aircraft.home', 'aircraft.subfleet.home'])->where('user_id', $user->id),
            ])
            ->findOrFail($id);

        if ($this->hasBidToken($request)) {
            $this->decorateBidSubfleets([$flight], $user);
        } else {
            $flight->setRelation(
                'subfleets',
                $flight->accessibleSubfleetsFor($user, ['aircraft', 'fares']),
            );
        }

        $flight->subfleets->loadMissing(SubfleetResource::AIRPORTS);
        $flight = $this->fareSvc->getReconciledFaresForFlight($flight);

        return new FlightResource($flight);
    }

    public function search(SearchFlightsRequest $request): AnonymousResourceCollection
    {
        /** @var User $user */
        $user = Auth::user();

        $onlyActive = !$request->filled('flight_id');

        $query = $this->flightSearchQuery->build($request, $onlyActive)
            ->whereHas('airline', function (Builder $q): void {
                $q->where('active', true);
            });

        // Allow the option to bypass some of these restrictions for the searches
        if (!$request->filled('ignore_restrictions') || $request->input('ignore_restrictions') === '0') {
            if (setting('pilots.restrict_to_company')) {
                $query->where('airline_id', $user->airline_id);
            }

            if (setting('operations.only_flights_from_current')) {
                $query->where('dpt_airport_id', $user->curr_airport_id);
            }
        }

        $filterByUser = setting('operations.restrict_aircraft_to_rank', false) || setting('operations.restrict_aircraft_to_typerating', false);
        if ($filterByUser) {
            $query->whereIn('id', $this->flightSvc->getAccessibleFlightIds($user));
        }

        $with = [
            'airline',
            'dpt_airport',
            'arr_airport',
            'alt_airport',
            'fares',
            'field_values',
            'simbrief' => fn (Relation $q) => $q->with(['aircraft.airport', 'aircraft.home', 'aircraft.subfleet.home'])->where('user_id', $user->id),
        ];

        $withBid = $this->hasBidToken($request);

        $query->with($with);

        // Whatever `with` asks for: the fares below load the subfleets anyway,
        // and without this they'd include those the pilot can't fly.
        if (!$withBid) {
            $query->withAccessibleSubfleets($user);
        }

        $perPage = paginate_limit($request->integer('limit') ?: null);
        $flights = $query->paginate($perPage);

        if ($withBid) {
            $this->decorateBidSubfleets($flights->getCollection(), $user);
        }

        foreach ($flights as $flight) {
            $this->fareSvc->getReconciledFaresForFlight($flight);
        }

        // One load for every flight's fleet, not one per flight.
        $flights->getCollection()->loadMissing(array_map(fn (string $relation): string => 'subfleets.'.$relation, SubfleetResource::AIRPORTS));

        return FlightResource::collection($flights);
    }

    /**
     * Check whether the request carries the controlled `bid` token in `?with=`.
     */
    private function hasBidToken(Request $request): bool
    {
        if (!$request->has('with')) {
            return false;
        }

        $tokens = array_map(trim(...), explode(',', (string) $request->input('with', '')));

        return in_array('bid', $tokens, true);
    }

    /**
     * Set each flight's `subfleets` relation to exactly the authenticated
     * user's bid subfleet on that flight. Loads `bid.aircraft.subfleet` with its
     * aircraft + fares — the same eager set the legacy accessible-fleet path
     * loads, so serialization (SubfleetResource reads `->aircraft`) does not
     * lazy-load. No fleet expansion is performed; a flight with no bid gets an
     * empty collection. When the flight's list does not accept the whole
     * subfleet, only the aircraft it accepts and the booked one are listed.
     * A bid with no aircraft (released after a hold ended) gets the flight's
     * eligible subfleets instead, so the pilot can pick again, listing only the
     * aircraft available to them (all of them while blocking is off).
     *
     * @param iterable<Flight> $flights
     */
    private function decorateBidSubfleets(iterable $flights, User $user): void
    {
        $flights = collect($flights);

        if ($flights->isEmpty()) {
            return;
        }

        // A pilot has one bid per flight at most.
        $bids = Bid::whereIn('flight_id', $flights->pluck('id'))
            ->where('user_id', $user->id)
            ->with('aircraft.subfleet.aircraft', 'aircraft.subfleet.fares')
            ->get()
            ->keyBy('flight_id');

        $accepted = app(FleetResolver::class)->forFlights($flights->whereIn('id', $bids->keys()));

        foreach ($flights as $flight) {
            $bid = $bids->get($flight->id);

            $flight->setRelation('subfleets', match (true) {
                $bid === null           => new EloquentCollection(),
                $bid->aircraft === null => $flight->accessibleSubfleetsFor($user, [
                    'aircraft' => fn (HasMany $aircraft): HasMany => $this->onlyAircraftAvailableTo($aircraft, $user),
                    'fares',
                ], $accepted[$flight->id]),
                default => $this->bookedSubfleet($bid->aircraft, $accepted[$flight->id]),
            });
        }
    }

    /**
     * @return EloquentCollection<int, Subfleet>
     */
    private function bookedSubfleet(Aircraft $aircraft, FleetAcceptance $acceptance): EloquentCollection
    {
        // Bids on the same subfleet share its instance, so each flight gets a copy.
        $subfleet = $aircraft->subfleet;

        return new EloquentCollection($subfleet === null ? [] : [
            $subfleet->copyWithAircraft($acceptance->aircraftOf($subfleet, $aircraft->id)),
        ]);
    }

    /**
     * Keep a subfleet's eager-loaded aircraft to those the pilot may take.
     *
     * @param  HasMany<Aircraft, Subfleet> $aircraft
     * @return HasMany<Aircraft, Subfleet>
     */
    private function onlyAircraftAvailableTo(HasMany $aircraft, User $user): HasMany
    {
        return $aircraft->availableTo($user);
    }

    /**
     * Output the flight briefing from simbrief or whatever other format
     *
     * @param string $id The flight ID, or the SimBrief ID (ACARS 2.x)
     */
    public function briefing(string $id): ResponseFactory|Response
    {
        /** @var ?SimBrief $simbrief */
        $simbrief = SimBrief::where(['flight_id' => $id, 'user_id' => Auth::id()])->first()
            ?? SimBrief::where(['id' => $id, 'user_id' => Auth::id()])->first();

        if ($simbrief === null) {
            throw new AssetNotFound(new Exception('Flight briefing not found'));
        }

        if (!$simbrief->ofp_json_path || !Storage::exists($simbrief->ofp_json_path)) {
            throw new AssetNotFound(new Exception('Flight briefing not found'));
        }

        $json = Storage::get($simbrief->ofp_json_path);

        return response($json, 200, [
            'Content-Type' => 'application/json',
        ]);
    }

    /**
     * Get a flight's route
     */
    public function route(string $id, Request $request): AnonymousResourceCollection
    {
        $flight = Flight::findOrFail($id);
        $route = $this->flightSvc->getRoute($flight);

        return NavdataResource::collection($route);
    }

    /**
     * Get a flight's aircrafts
     */
    public function aircraft(string $id, Request $request): EloquentCollection
    {
        /** @var Flight $flight */
        $flight = Flight::findOrFail($id);

        /** @var User $user */
        $user = Auth::user();

        return Aircraft::query()
            ->allowedFor($user, $flight)
            ->where('state', AircraftState::PARKED)
            ->where('status', AircraftStatus::ACTIVE)
            ->withCount([
                'bid',
                'simbriefs' => fn (Builder $q) => $q->whereNull('pirep_id'),
            ])
            ->orderBy('icao')
            ->orderBy('registration')
            ->get();
    }
}
