<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\Service;
use App\Exceptions\BidExistsForAircraft;
use App\Features\AircraftHolds\Actions\HoldAircraft;
use App\Features\AircraftHolds\Actions\ReleaseAircraft;
use App\Features\AircraftHolds\Exceptions\AircraftAlreadyHeld;
use App\Features\Bids\Actions\PlaceBid;
use App\Features\Bids\Queries\EligibleAircraft;
use App\Features\Tour\TourService;
use App\Models\Aircraft;
use App\Models\Bid;
use App\Models\Flight;
use App\Models\Pirep;
use App\Models\SimBrief;
use App\Models\Subfleet;
use App\Models\User;
use Carbon\CarbonInterface;
use Exception;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class BidService extends Service
{
    public function __construct(
        private readonly FareService $fareSvc,
    ) {}

    /**
     * Get a specific bid for a user
     */
    public function getBid(User $user, $bid_id): ?Bid
    {
        $with = [
            'aircraft',
            'aircraft.subfleet',
            'flight',
            'flight.dpt_airport',
            'flight.arr_airport',
            'flight.alt_airport',
            'flight.fares',
            'flight.simbrief' => function ($query) use ($user): void {
                $query->where('user_id', $user->id);
            },
            'flight.simbrief.aircraft',
            'flight.simbrief.aircraft.subfleet',
        ];

        /** @var ?Bid $bid */
        $bid = Bid::with($with)->where(['id' => $bid_id])->first();
        if ($bid === null) {
            return null;
        }

        if ($bid->flight !== null) {
            if ($bid->aircraft !== null) {
                // Bid is for a specific aircraft — show only that aircraft's subfleet
                $bid->flight->setRelation(
                    'subfleets',
                    $bid->flight->subfleets()
                        ->where('subfleets.id', $bid->aircraft->subfleet_id)
                        ->with([
                            'fares',
                            'aircraft' => fn ($q) => $q->where('id', $bid->aircraft_id),
                        ])
                        ->get(),
                );
            } else {
                $bid->flight->setRelation(
                    'subfleets',
                    $bid->flight->accessibleSubfleetsFor($user, ['aircraft.bid', 'fares']),
                );
            }

            $this->fareSvc->getReconciledFaresForFlight($bid->flight);
        }

        return $bid;
    }

    /**
     * Find all of the bids for a given user, most recently briefed first.
     *
     * The pilot's own SimBrief for the bid's flight is the ordering key: a bid
     * is "current" because a briefing was just generated for it, not because it
     * was clicked on last. Bids with no briefing follow, newest bid first.
     *
     *
     * @return Bid[]
     */
    public function findBidsForUser(User $user, array $relations = ['subfleets', 'simbrief_aircraft']): Collection|array|null
    {
        $with = [
            'aircraft',
            'flight',
            'flight.airline',
            'flight.dpt_airport',
            'flight.arr_airport',
            'flight.alt_airport',
            'flight.fares',
            'flight.field_values',
            'flight.simbrief' => function ($query) use ($user): void {
                $query->where('user_id', $user->id);
            },
        ];

        $loadSubfleets = in_array('subfleets', $relations, true);

        if ($loadSubfleets) {
            // Eager-load filtered subfleets + their fares + aircraft via the
            // access-policy scope in a single query plan per relation.
            $with['flight'] = fn ($q) => $q->withAccessibleSubfleets($user);
        }

        if (in_array('simbrief_aircraft', $relations, true)) {
            $with = array_merge($with, [
                'flight.simbrief.aircraft',
                'flight.simbrief.aircraft.subfleet',
                'flight.simbrief.aircraft.subfleet.fares',
            ]);
        }

        // Newest bid first, tie-broken on the id. This is the base order the
        // briefing sort below falls back to, and on its own it is already
        // total: `bids`.`created_at` is a second-precision timestamp, so two
        // bids placed in the same second compare equal and would otherwise come
        // back in whatever order the driver returned. The id is auto-increment,
        // so a higher one is the later bid.
        $bids = Bid::with($with)
            ->where(['user_id' => $user->id])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        if ($loadSubfleets) {
            foreach ($bids as $bid) {
                if ($bid->flight === null) {
                    continue;
                }

                // If the bid is for a specific aircraft, narrow the subfleet list
                // to that aircraft's subfleet only — preserves the historic UX of
                // showing only the booked aircraft on the bid card.
                if ($bid->aircraft !== null) {
                    $bid->flight->setRelation(
                        'subfleets',
                        $bid->flight->subfleets->where('id', $bid->aircraft->subfleet_id)->values(),
                    );
                }

                $this->fareSvc->getReconciledFaresForFlight($bid->flight);
            }
        }

        return $this->briefedFirst($bids);
    }

    /**
     * Order bids by how recently the pilot briefed them, newest first, leaving
     * bids with no briefing behind those that have one.
     *
     * Sorted here rather than in the query because ordering on the briefing
     * timestamp means ordering on a nullable correlated value, and the two
     * databases phpVMS supports disagree about where those nulls land: on a
     * DESC sort Postgres puts NULLs first and MySQL puts them last. Expressing
     * "nulls last" portably in SQL means a raw COALESCE with a driver-specific
     * cast, for a list that is one pilot's bids and already has its simbrief
     * eager-loaded.
     *
     * The sort is stable (PHP 8), so bids that are equal on briefing — which
     * includes every bid with no briefing at all — keep the query's newest-bid
     * -first order.
     *
     * @param  Collection<int, Bid> $bids
     * @return Collection<int, Bid>
     */
    private function briefedFirst(Collection $bids): Collection
    {
        return $bids->sort(function (Bid $a, Bid $b): int {
            $aAt = $a->flight?->simbrief?->created_at;
            $bAt = $b->flight?->simbrief?->created_at;

            // No briefing means no recency to compare, so it sorts after every
            // bid that has one instead of landing at whichever end the
            // comparison happened to put it.
            if ($aAt === null || $bAt === null) {
                return ($aAt === null ? 1 : 0) <=> ($bAt === null ? 1 : 0);
            }

            return $bAt <=> $aAt;
        })->values();
    }

    /**
     * Place a bid. Kept for existing callers; the logic and the `GatePlacingBid`
     * gate live in {@see PlaceBid}.
     */
    public function addBid(Flight $flight, User $user, ?Aircraft $aircraft = null): Bid
    {
        return app(PlaceBid::class)->handle($flight, $user, $aircraft);
    }

    /**
     * Kept for existing callers; see {@see EligibleAircraft}.
     *
     * @return Builder<Aircraft>
     */
    public function eligibleAircraftQuery(Flight $flight, User $user, ?int $subfleetId = null): Builder
    {
        return app(EligibleAircraft::class)->for($flight, $user, $subfleetId);
    }

    /**
     * @return Collection<int, Subfleet>
     */
    public function configuredSubfleets(Flight $flight): Collection
    {
        return $flight->configuredSubfleets(['airline']);
    }

    /**
     * Remove a bid from a given flight
     */
    public function removeBid(Flight $flight, User $user): void
    {
        DB::transaction(function () use ($flight, $user): void {
            $lockedFlight = Flight::query()->whereKey($flight->id)->lockForUpdate()->first();
            if (!$lockedFlight instanceof Flight) {
                return;
            }

            $this->forgetBids(
                Bid::query()
                    ->with('aircraft')
                    ->where('flight_id', $lockedFlight->id)
                    ->where('user_id', $user->id)
                    ->get(),
            );

            // One model at a time, so SimBriefObserver frees each OFP's aircraft.
            if ((bool) setting('simbrief.only_bids', false)) {
                SimBrief::query()
                    ->where('user_id', $user->id)
                    ->where('flight_id', $lockedFlight->id)
                    ->whereNull('pirep_id')
                    ->get()
                    ->each->delete();
            }

            $this->recomputeFlightBidState($lockedFlight);
        });
    }

    /**
     * Release the aircraft hold of each bid, then delete the bids.
     *
     * @param EloquentCollection<int, Bid> $bids
     */
    public function forgetBids(EloquentCollection $bids): void
    {
        if ($bids->isEmpty()) {
            return;
        }

        DB::transaction(function () use ($bids): void {
            $bids->loadMissing('aircraft');

            foreach ($bids as $bid) {
                if ($bid->aircraft instanceof Aircraft) {
                    app(ReleaseAircraft::class)->handle($bid->aircraft, $bid);
                }
            }

            Bid::query()->whereKey($bids->modelKeys())->delete();
        });
    }

    public function removeBidById(int $bidId): void
    {
        $bid = Bid::query()->with(['flight', 'user'])->find($bidId);
        if ($bid?->flight && $bid->user) {
            $this->removeBid($bid->flight, $bid->user);
        }
    }

    public function removeBidsForFlight(Flight $flight): void
    {
        foreach (Bid::query()->where('flight_id', $flight->id)->with('user')->get() as $bid) {
            if ($bid->user) {
                $this->removeBid($flight, $bid->user);
            }
        }
    }

    public function removeBidsForUser(User $user): void
    {
        // The pilot is going away, so their live tours end rather than sitting
        // at in_progress with no bids left. This drops the tour bids too.
        app(TourService::class)->cancelLiveToursFor($user);

        foreach (Bid::query()->where('user_id', $user->id)->with('flight')->get() as $bid) {
            if ($bid->flight) {
                $this->removeBid($bid->flight, $user);
            }
        }
    }

    /**
     * If the setting is enabled, remove the bid
     *
     * @throws Exception
     */
    public function removeBidForPirep(Pirep $pirep): void
    {
        $flight = $pirep->flight;
        if (!$flight) {
            return;
        }

        Log::info('Removing bid for user: '.$pirep->user->ident.' on flight '.$flight->ident);
        $this->removeBid($flight, $pirep->user);
    }

    /**
     * Public so the tour path can run the identical guard against leg 1 rather
     * than reimplementing it. Not part of the ordinary bid API.
     */
    public function assertFlightMayBeBid(Flight $flight, User $user): void
    {
        if ((bool) setting('pilots.restrict_to_company', false)
            && $flight->airline_id !== $user->airline_id) {
            throw ValidationException::withMessages([
                'flightId' => 'This flight is not available to your company.',
            ]);
        }

        if ((bool) setting('operations.only_flights_from_current', false)
            && $flight->dpt_airport_id !== $user->curr_airport_id) {
            throw ValidationException::withMessages([
                'flightId' => 'You must be at the departure airport to place this bid.',
            ]);
        }

    }

    /**
     * Public for the same reason as assertFlightMayBeBid().
     *
     * @throws BidExistsForAircraft when the aircraft is reserved by another pilot's bid or held for someone else
     */
    public function assertAircraftMayBeBid(Flight $flight, User $user, Aircraft $aircraft): void
    {
        $reserved = (bool) setting('operations.block_aircraft', false)
            && (
                Bid::query()
                    ->where('aircraft_id', $aircraft->id)
                    ->where('user_id', '!=', $user->id)
                    ->exists()
                || !$aircraft->isAvailableTo($user)
            );

        $eligible = $this->eligibleAircraftQuery($flight, $user)->whereKey($aircraft->id)->exists();

        if ($reserved) {
            throw new BidExistsForAircraft($aircraft);
        }

        if ($eligible) {
            return;
        }

        throw ValidationException::withMessages([
            'aircraftId' => 'This aircraft is no longer eligible. Refresh the aircraft list.',
        ]);
    }

    /**
     * When a bid's aircraft hold lapses: the bid's age plus `bids.expire_time`
     * hours, or null when bids never expire.
     */
    public function bidHoldUntil(Bid $bid): ?CarbonInterface
    {
        $expireHours = max(0, (int) setting('bids.expire_time', 0));
        if ($expireHours === 0) {
            return null;
        }

        return ($bid->created_at ?? Carbon::now('UTC'))->copy()->utc()->addHours($expireHours);
    }

    /**
     * Hold the aircraft for the bid. Does nothing when the aircraft is already
     * held for the bid's pilot by something else (a tour, a module, another bid).
     *
     * @throws BidExistsForAircraft when someone else holds the aircraft
     */
    public function holdAircraftForBid(Bid $bid, Aircraft $aircraft): void
    {
        $aircraft->refresh();

        if ($aircraft->isHeld()
            && !$aircraft->isHeldBy($bid)
            && $aircraft->held_for_user_id === $bid->user_id) {
            return;
        }

        try {
            app(HoldAircraft::class)->handle($aircraft, $bid, $bid->user, $this->bidHoldUntil($bid));
        } catch (AircraftAlreadyHeld) {
            throw new BidExistsForAircraft($aircraft);
        }
    }

    /** Public so the tour path can settle `has_bid` across all N legs it creates. */
    public function recomputeFlightBidState(Flight $flight): void
    {
        $hasBid = Bid::query()->where('flight_id', $flight->id)->exists();
        if ($flight->has_bid !== $hasBid) {
            $flight->has_bid = $hasBid;
            $flight->save();
        }
    }
}
