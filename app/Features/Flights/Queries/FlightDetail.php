<?php

declare(strict_types=1);

namespace App\Features\Flights\Queries;

use App\Features\Fleet\Queries\FleetResolver;
use App\Http\Data\FlightDetailData;
use App\Http\Data\FlightDispatchPolicyData;
use App\Models\Bid;
use App\Models\Flight;
use App\Models\Subfleet;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\Relation;

/**
 * One flight as the flight page shows it: the detail DTO and the dispatch
 * policy, built as `FlightController::show()` builds them (soft-deleted
 * airlines and airports included), with the model, the pilot's bid on it, the
 * name of the first subfleet the pilot may fly it with, and the registrations
 * accepted of each subfleet that is accepted only in part. Once there are any,
 * they come with the names of all the other subfleets.
 */
final readonly class FlightDetail
{
    public function __construct(private VisibleFlights $flights, private FleetResolver $fleets) {}

    /**
     * @return array{flight: FlightDetailData, policy: FlightDispatchPolicyData, model: Flight, bid: ?Bid, subfleet: ?string, registrations: list<string>}
     */
    public function handle(User $user, int|string $flightId): array
    {
        $flight = $this->flights->for($user)
            ->with([
                'airline'     => fn (Relation $query) => $query->withTrashed(),
                'alt_airport' => fn (Relation $query) => $query->withTrashed(),
                'arr_airport' => fn (Relation $query) => $query->withTrashed(),
                'dpt_airport' => fn (Relation $query) => $query->withTrashed(),
            ])
            ->findOrFail($flightId);
        $accepted = $this->fleets->forFlight($flight);
        $flight->setRelation('subfleets', $flight->accessibleSubfleetsFor($user, ['airline'], $accepted));
        $first = $flight->subfleets->first();
        $registrations = array_intersect_key($accepted->partialRegistrations(), $flight->subfleets->getDictionary());

        $bid = Bid::query()->with('aircraft.subfleet')->where(['user_id' => $user->id, 'flight_id' => $flight->id])->first();
        $pilotAtLimit = !(bool) setting('bids.allow_multiple_bids', false)
            && Bid::query()->where('user_id', $user->id)->exists();
        $policy = FlightDispatchPolicyData::fromSettings($pilotAtLimit);

        return [
            'flight' => FlightDetailData::fromModel(
                $flight,
                $bid ? [$flight->id => $bid->id] : [],
                $policy,
                $pilotAtLimit,
                $policy->requireCurrentAirport && $flight->dpt_airport_id !== $user->curr_airport_id,
            ),
            'policy'   => $policy,
            'model'    => $flight,
            'bid'      => $bid,
            'subfleet' => $first?->name,
            // The page names the first subfleet only, so the others name themselves.
            // Registrations alone would read as all the flight accepts.
            'registrations' => $registrations === [] ? [] : $flight->subfleets
                ->map(fn (Subfleet $subfleet): string => implode(': ', array_filter([
                    $subfleet->is($first) ? '' : $subfleet->name,
                    implode(', ', $registrations[$subfleet->id] ?? []),
                ])))
                ->filter()
                ->values()
                ->all(),
        ];
    }
}
