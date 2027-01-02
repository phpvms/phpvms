<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\Service;
use App\Events\BidFlightDeleted;
use App\Events\UserBidsChanged;
use App\Exceptions\BidExistsForAircraft;
use App\Features\AircraftHolds\Actions\HoldAircraft;
use App\Features\AircraftHolds\Actions\ReleaseAircraft;
use App\Features\AircraftHolds\Exceptions\AircraftAlreadyHeld;
use App\Features\Bids\Actions\PlaceBid;
use App\Features\Bids\Queries\EligibleAircraft;
use App\Features\Fleet\Queries\FleetResolver;
use App\Features\Tour\Models\UserTour;
use App\Features\Tour\TourService;
use App\Http\Resources\SubfleetResource;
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
use Illuminate\Database\Eloquent\Relations\Relation;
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
    public function getBid(User $user, int|string $bid_id): ?Bid
    {
        $with = [
            'aircraft',
            'aircraft.subfleet',
            'flight',
            'flight.dpt_airport',
            'flight.arr_airport',
            'flight.alt_airport',
            'flight.fares',
            'flight.simbrief' => function (Relation $query) use ($user): void {
                $query->where('user_id', $user->id);
            },
            'flight.simbrief.aircraft',
            'flight.simbrief.aircraft.subfleet',
        ];

        /** @var ?Bid $bid */
        $bid = Bid::with($with)->where(['id' => $bid_id, 'user_id' => $user->id])->first();
        if ($bid === null) {
            return null;
        }

        if ($bid->flight !== null) {
            if ($bid->aircraft !== null) {
                $bid->flight->setRelation('subfleets', $this->bookedSubfleet($bid->flight, $bid->aircraft));
            } else {
                $bid->flight->setRelation(
                    'subfleets',
                    $bid->flight->accessibleSubfleetsFor($user, ['aircraft.bid', 'fares']),
                );
            }

            $bid->flight->subfleets->loadMissing(SubfleetResource::AIRPORTS);
            $this->fareSvc->getReconciledFaresForFlight($bid->flight);
        }

        return $bid;
    }

    /**
     * The booked aircraft's subfleet, holding only that aircraft. It does not
     * matter whether the list still accepts the aircraft: a pilot whose bid
     * already holds it may use it after the list changes, so the bid keeps
     * showing it. Empty when neither the flight nor its bundle has a live list.
     *
     * @return EloquentCollection<int, Subfleet>
     */
    private function bookedSubfleet(Flight $flight, Aircraft $aircraft): EloquentCollection
    {
        if (app(FleetResolver::class)->forFlight($flight)->isOpen()) {
            return new EloquentCollection();
        }

        $subfleets = Subfleet::query()
            ->whereKey($aircraft->subfleet_id)
            ->with([
                'fares',
                'aircraft' => fn (Relation $q) => $q->where('id', $aircraft->id),
            ])
            ->get();

        return $flight->pairSubfleets($subfleets);
    }

    /**
     * Narrow the listed subfleets of each bid that is for a specific aircraft to
     * that aircraft's subfleet. The booked aircraft is added when the flight list
     * left it out, for the same reason and with the same exception as in
     * bookedSubfleet().
     *
     * @param Collection<int, Bid> $bids with their aircraft and listed flight loaded
     */
    private function narrowToBookedSubfleet(Collection $bids): void
    {
        $locked = $bids->filter(fn (Bid $bid): bool => $bid->flight !== null && $bid->aircraft !== null);

        foreach ($locked as $bid) {
            $bid->flight->setRelation(
                'subfleets',
                $bid->flight->subfleets->where('id', $bid->aircraft->subfleet_id)->values(),
            );
        }

        $leftOut = $locked->reject(
            fn (Bid $bid): bool => $bid->flight->subfleets->first()?->aircraft->contains($bid->aircraft) ?? false
        );
        $accepted = app(FleetResolver::class)->forFlights($leftOut->pluck('flight'));
        $leftOut = $leftOut->reject(fn (Bid $bid): bool => $accepted[$bid->flight->id]->isOpen());

        $subfleets = Subfleet::query()
            ->with([
                'aircraft' => fn (Relation $aircraft) => $aircraft->whereKey($leftOut->pluck('aircraft_id')),
                'aircraft.bid',
                'fares',
            ])
            ->findMany($leftOut->pluck('aircraft.subfleet_id')->unique());

        foreach ($leftOut as $bid) {
            $subfleet = $subfleets->find($bid->aircraft->subfleet_id);

            if ($subfleet === null) {
                continue;
            }

            $booked = $subfleet->aircraft->where('id', $bid->aircraft_id)->values();
            $listed = $bid->flight->subfleets->first();

            if ($listed !== null) {
                $listed->setRelation('aircraft', $listed->aircraft->merge($booked)->sortBy('id')->values());

                continue;
            }

            $bid->flight->setRelation('subfleets', $bid->flight->pairSubfleets(
                new EloquentCollection([$subfleet->copyWithAircraft($booked)])
            ));
        }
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
            'flight.simbrief' => function (Relation $query) use ($user): void {
                $query->where('user_id', $user->id);
            },
        ];

        $loadSubfleets = in_array('subfleets', $relations, true);

        if ($loadSubfleets) {
            // The scope also loads the subfleets' fares and aircraft.
            $with['flight'] = fn (Relation $q) => $q->withAccessibleSubfleets($user);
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
            $this->narrowToBookedSubfleet($bids);

            foreach ($bids->pluck('flight')->filter() as $flight) {
                $this->fareSvc->getReconciledFaresForFlight($flight);
            }
        }

        // One load for every bid's aircraft and fleet, not one per bid.
        $bids->loadMissing([
            'aircraft.airport',
            'aircraft.home',
            ...array_map(fn (string $relation): string => 'flight.subfleets.'.$relation, $loadSubfleets ? SubfleetResource::AIRPORTS : []),
        ]);

        if (in_array('simbrief_aircraft', $relations, true)) {
            $bids->loadMissing(array_map(
                fn (string $relation): string => 'flight.simbrief.aircraft.'.$relation,
                ['airport', 'home', 'subfleet.home'],
            ));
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
    public function removeBid(Flight $flight, User $user, bool $announce = true): bool
    {
        return DB::transaction(function () use ($flight, $user, $announce): bool {
            $lockedFlight = Flight::query()->whereKey($flight->id)->lockForUpdate()->first();
            if (!$lockedFlight instanceof Flight) {
                return false;
            }

            $removed = $this->forgetBids(
                Bid::query()
                    ->with('aircraft')
                    ->where('flight_id', $lockedFlight->id)
                    ->where('user_id', $user->id)
                    ->get(),
                $announce,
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

            return $removed > 0;
        });
    }

    /**
     * Delete the bids and release the aircraft hold of each.
     *
     * @param EloquentCollection<int, Bid> $bids
     * @param bool                         $announce false when the caller sends UserBidsChanged itself
     */
    public function forgetBids(EloquentCollection $bids, bool $announce = true): int
    {
        if ($bids->isEmpty()) {
            return 0;
        }

        return DB::transaction(function () use ($bids, $announce): int {
            // One check for the lot: many bids on one flight often hold nothing
            $anyHeld = Aircraft::withTrashed()
                ->where('held_by_type', $bids->first()->getMorphClass())
                ->whereIn('held_by_id', array_map(strval(...), $bids->modelKeys()))
                ->exists();

            // Deleted first, so a hold never passes to another bid of this batch
            $deleted = Bid::query()->whereKey($bids->modelKeys())->delete();

            if ($anyHeld) {
                foreach ($bids as $bid) {
                    app(ReleaseAircraft::class)->handleAllHeldBy($bid);
                }
            }

            if ($announce && $deleted > 0) {
                foreach ($bids->pluck('user_id')->unique() as $userId) {
                    UserBidsChanged::dispatch($userId);
                }
            }

            return $deleted;
        });
    }

    public function removeBidById(int $bidId): void
    {
        $bid = Bid::query()->with(['flight', 'user'])->find($bidId);
        if ($bid?->flight && $bid->user) {
            $this->removeBid($bid->flight, $bid->user);
        }
    }

    /**
     * The flights are being deleted: drop every bid on them and tell each pilot.
     * Batched, so a popular flight does not cost a removeBid() per pilot.
     *
     * @param EloquentCollection<int, Flight> $flights
     */
    public function removeBidsForFlights(EloquentCollection $flights): void
    {
        $bids = DB::transaction(function () use ($flights): EloquentCollection {
            $ids = $flights->modelKeys();

            // With trashed: this runs after a soft delete
            Flight::withTrashed()->whereKey($ids)->lockForUpdate()->get(['id']);

            $bids = Bid::query()->with(['aircraft', 'user'])->whereIn('flight_id', $ids)->get();
            if ($bids->isEmpty()) {
                return $bids;
            }

            $this->forgetBids($bids);

            if ((bool) setting('simbrief.only_bids', false)) {
                SimBrief::query()
                    ->whereIn('user_id', $bids->pluck('user_id'))
                    ->whereIn('flight_id', $ids)
                    ->whereNull('pirep_id')
                    ->get()
                    ->each->delete();
            }

            Flight::withTrashed()->whereKey($ids)->update(['has_bid' => false]);

            return $bids;
        });

        if ($bids->isEmpty()) {
            return;
        }

        // A run cannot finish with a deleted leg in it. Outside the transaction
        // above: the tour side locks the pilot before any flight.
        UserTour::query()
            ->whereKey($bids->pluck('user_tour_id')->filter()->unique())
            ->get()
            ->each(fn (UserTour $tour) => app(TourService::class)->dropLegs($tour, $flights->modelKeys()));

        $byId = $flights->loadMissing(['airline', 'dpt_airport', 'arr_airport'])->keyBy('id');

        foreach ($bids as $bid) {
            $flight = $byId->get($bid->flight_id);

            if ($flight instanceof Flight && $bid->user instanceof User) {
                event(new BidFlightDeleted(
                    $bid->user,
                    $flight->id,
                    $flight->ident,
                    $flight->dpt_icao.' - '.$flight->arr_icao,
                ));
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
                'flightId' => __('bids.other_company'),
            ]);
        }

        // The pilot's own flight may be kept out of the schedule.
        if (!$flight->visible
            && ($flight->owner_type !== $user->getMorphClass() || (string) $flight->owner_id !== (string) $user->id)) {
            throw ValidationException::withMessages([
                'flightId' => __('bids.flight_unavailable'),
            ]);
        }

        if ((bool) setting('operations.only_flights_from_current', false)
            && $flight->dpt_airport_id !== $user->curr_airport_id) {
            throw ValidationException::withMessages([
                'flightId' => __('bids.not_at_departure'),
            ]);
        }

        if (Flight::query()->whereKey($flight->id)->scheduledToday()->doesntExist()) {
            throw ValidationException::withMessages([
                'flightId' => __('bids.not_scheduled_today'),
            ]);
        }
    }

    /**
     * Public for the same reason as assertFlightMayBeBid().
     *
     * @throws BidExistsForAircraft when the aircraft is held for someone else
     * @throws ValidationException  when the aircraft is not eligible
     */
    public function assertAircraftMayBeBid(Flight $flight, User $user, Aircraft $aircraft): void
    {
        if (!$aircraft->isAvailableTo($user)) {
            throw new BidExistsForAircraft($aircraft);
        }

        if ($this->eligibleAircraftQuery($flight, $user)->whereKey($aircraft->id)->exists()) {
            return;
        }

        throw ValidationException::withMessages([
            'aircraftId' => __('bids.aircraft_ineligible'),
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
