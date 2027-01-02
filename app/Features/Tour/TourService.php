<?php

declare(strict_types=1);

namespace App\Features\Tour;

use App\Contracts\Service;
use App\Enums\PirepState;
use App\Events\ProcessAward;
use App\Events\UserBidsChanged;
use App\Exceptions\BidExistsForAircraft;
use App\Exceptions\BidExistsForFlight;
use App\Exceptions\UserBidLimit;
use App\Features\AircraftHolds\Actions\HoldAircraft;
use App\Features\AircraftHolds\Actions\ReleaseAircraft;
use App\Features\AircraftHolds\Actions\RenewAircraftHold;
use App\Features\AircraftHolds\Exceptions\AircraftAlreadyHeld;
use App\Features\Fleet\Queries\FleetResolver;
use App\Features\Tour\Enums\TourStatus;
use App\Features\Tour\Events\TourCancelled;
use App\Features\Tour\Events\TourCompleted;
use App\Features\Tour\Events\TourExpired;
use App\Features\Tour\Events\TourLegCompleted;
use App\Features\Tour\Events\TourStarted;
use App\Features\Tour\Exceptions\RefusedByAnotherLeg;
use App\Features\Tour\Models\UserTour;
use App\Models\Aircraft;
use App\Models\Bid;
use App\Models\Flight;
use App\Models\Pirep;
use App\Models\User;
use App\Services\BidService;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The whole lifecycle of one pilot's run through a tour bundle: start, advance,
 * cancel, expire.
 *
 * The service owns tour state only. Bid mechanics stay in BidService — this
 * calls back into it for the leg-1 guards, the `has_bid` recompute and every
 * bid removal, rather than reimplementing any of them.
 */
class TourService extends Service
{
    public function __construct(
        private readonly BidService $bidSvc,
        private readonly HoldAircraft $holdAircraft,
        private readonly RenewAircraftHold $renewHold,
        private readonly ReleaseAircraft $releaseAircraft,
        private readonly FleetResolver $fleets,
    ) {}

    /**
     * Bid a whole tour: every leg, one aircraft, one `user_tours` row.
     *
     * `$anyLeg` is whichever flight the pilot actually clicked. The tour always
     * starts at leg 1 regardless, and the bid handed back is the one for the
     * flight they named — BidService::addBid() is typed `: Bid` and its callers
     * expect that flight's bid.
     *
     * The run holds the aircraft for the pilot; the leg bids hold nothing of
     * their own.
     *
     * @throws BidExistsForAircraft when the aircraft is held for another pilot
     * @throws ValidationException  when the tour or the aircraft cannot be used
     */
    public function start(Flight $anyLeg, User $user, ?Aircraft $aircraft = null): Bid
    {
        $bundle = $anyLeg->bundle;
        if ($bundle === null) {
            throw ValidationException::withMessages([
                'flightId' => __('tours.errors.no_legs'),
            ]);
        }

        $sequence = $bundle->tourLegSequence();

        if (!$sequence['valid']) {
            throw ValidationException::withMessages([
                'flightId' => match ($sequence['problem']) {
                    'missing'   => __('tours.errors.missing_leg', ['leg' => $sequence['leg']]),
                    'duplicate' => __('tours.errors.duplicate_leg', ['leg' => $sequence['leg']]),
                    default     => __('tours.errors.no_legs'),
                },
            ]);
        }

        /** @var Collection<int, Flight> $legs */
        $legs = $sequence['flights'];
        $firstLeg = $legs->first();

        return DB::transaction(function () use ($anyLeg, $user, $aircraft, $bundle, $legs, $firstLeg): Bid {
            // Same three locks in the same order as PlaceBid, taken before any
            // consistent read, so a tour start, a bid and a hold never deadlock
            // against each other. The user lock is what makes a
            // double-submitted start return the existing tour instead of dying
            // on bids_user_flight_unique.
            $lockedUser = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $lockedFirstLeg = Flight::query()->whereKey($firstLeg->id)->lockForUpdate()->firstOrFail();
            $lockedAircraft = $aircraft instanceof Aircraft
                ? Aircraft::query()->whereKey($aircraft->id)->lockForUpdate()->firstOrFail()
                : null;

            $existing = UserTour::query()
                ->where('user_id', $lockedUser->id)
                ->where('bundle_id', $bundle->id)
                ->where('status', TourStatus::InProgress)
                ->first();

            if ($existing instanceof UserTour) {
                return $this->bidFor($lockedUser, $anyLeg);
            }

            // Behind the user lock, so two concurrent starts serialize and
            // cannot both slip under the limit. 0 means unlimited.
            $maxInProgress = (int) setting('tours.max_in_progress', 1);
            if ($maxInProgress > 0) {
                $inProgress = UserTour::query()
                    ->where('user_id', $lockedUser->id)
                    ->where('status', TourStatus::InProgress)
                    ->count();

                if ($inProgress >= $maxInProgress) {
                    throw ValidationException::withMessages([
                        'flightId' => $maxInProgress === 1
                            ? 'You already have a tour in progress. Finish or cancel it before starting another.'
                            : "You can have at most {$maxInProgress} tours in progress.",
                    ]);
                }
            }

            // Leg 1 runs the full gauntlet. Of legs 2..N only the fleet list can
            // be checked, as they depart elsewhere and the aircraft is not
            // PARKED there.
            $this->bidSvc->assertFlightMayBeBid($lockedFirstLeg, $lockedUser);

            if (!(bool) setting('bids.allow_multiple_bids', false)
                && Bid::query()->where('user_id', $lockedUser->id)->exists()) {
                throw new UserBidLimit($lockedUser);
            }

            if ((bool) setting('bids.disable_flight_on_bid', false)
                && Bid::query()->where('flight_id', $lockedFirstLeg->id)->exists()) {
                throw new BidExistsForFlight($lockedFirstLeg);
            }

            if ((bool) setting('operations.block_aircraft', false) && $lockedAircraft === null) {
                throw ValidationException::withMessages([
                    'aircraftId' => __('tours.errors.select_aircraft'),
                ]);
            }

            if ($lockedAircraft instanceof Aircraft) {
                $this->bidSvc->assertAircraftMayBeBid($lockedFirstLeg, $lockedUser, $lockedAircraft);
                $this->assertLegsAccept(
                    $legs->keyBy('route_leg'),
                    $lockedAircraft,
                    (bool) setting('operations.block_aircraft', false)
                        ? 'tours.errors.aircraft_not_on_leg'
                        : 'tours.errors.aircraft_not_on_leg_start',
                );
            }

            $tour = UserTour::query()->create([
                'user_id'        => $lockedUser->id,
                'bundle_id'      => $bundle->id,
                'aircraft_id'    => $lockedAircraft?->id,
                'pirep_id'       => null,
                'flight_id'      => $firstLeg->id,
                'name'           => $bundle->name,
                'description'    => $bundle->description,
                'status'         => TourStatus::InProgress,
                'legs_total'     => $legs->count(),
                'legs_completed' => 0,
                'legs'           => $legs->map(fn (Flight $leg): array => [
                    'flight_id' => $leg->id,
                    'route_leg' => $leg->route_leg,
                    'pirep_id'  => null,
                    'filed_at'  => null,
                ])->values()->all(),
                // Always set explicitly: the column is nullable in the database
                // for a MySQL timestamp reason, not because a tour may lack one.
                'started_at' => Carbon::now('UTC'),
            ]);

            if ($lockedAircraft instanceof Aircraft) {
                $this->holdForRun($lockedAircraft, $tour, $lockedUser);
            }

            foreach ($legs as $leg) {
                // An earlier bid on a leg (bids.allow_multiple_bids) joins the
                // run: free the aircraft it held, or nothing would ever release it.
                $existing = Bid::query()
                    ->where('user_id', $lockedUser->id)
                    ->where('flight_id', $leg->id)
                    ->first();

                if ($existing instanceof Bid) {
                    $this->releaseAircraft->handleAllHeldBy($existing);
                    Bid::query()->whereKey($existing->id)->update(['aircraft_released_at' => null]);
                }

                Bid::query()->updateOrCreate(
                    ['user_id' => $lockedUser->id, 'flight_id' => $leg->id],
                    ['aircraft_id' => $lockedAircraft?->id, 'user_tour_id' => $tour->id],
                );

                $this->bidSvc->recomputeFlightBidState($leg);
            }

            TourStarted::dispatch($tour);
            UserBidsChanged::dispatch($lockedUser->id);

            return $this->bidFor($lockedUser, $anyLeg);
        }, 3);
    }

    /**
     * Record a filed leg against the pilot's running tour.
     *
     * Called after PirepService::handleDiversion() on purpose: a diversion nulls
     * the PIREP's `flight_id`, which drops it out of tour tracking entirely, and
     * the PirepDiverted listener has already cancelled the run by then.
     */
    public function advance(Pirep $pirep): void
    {
        if ($pirep->flight_id === null) {
            return;
        }

        $tour = $this->liveTourForFlight($pirep->user_id, $pirep->flight_id);
        if (!$tour instanceof UserTour) {
            return;
        }

        $legs = $tour->legs ?? [];
        $matched = false;
        $newlyFiledLegs = [];

        foreach ($legs as $index => $leg) {
            if (($leg['flight_id'] ?? null) === $pirep->flight_id) {
                if (($leg['pirep_id'] ?? null) !== $pirep->id) {
                    $newlyFiledLegs[] = (int) ($leg['route_leg'] ?? $index + 1);
                }

                $legs[$index]['pirep_id'] = $pirep->id;
                $legs[$index]['filed_at'] = ($pirep->submitted_at ?? Carbon::now('UTC'))->toIso8601String();
                $matched = true;
            }
        }

        if (!$matched) {
            return;
        }

        // Derived, never incremented: legs can be filed out of order, and
        // PirepService::submit() hands back the prior PIREP on a re-file, so a
        // counter would double-count one and mark a tour complete with a leg
        // still unflown.
        $completed = 0;
        foreach ($legs as $leg) {
            if (($leg['pirep_id'] ?? null) === null) {
                break;
            }

            $completed++;
        }

        $everyLegFiled = collect($legs)->every(fn (array $leg): bool => ($leg['pirep_id'] ?? null) !== null);

        $tour->legs = $legs;
        $tour->legs_completed = $completed;
        $tour->pirep_id = $pirep->id;

        if ($everyLegFiled) {
            $this->complete($tour);
        } else {
            $tour->flight_id = $legs[$completed]['flight_id'] ?? null;
            $tour->save();
            $this->renewAircraftHold($tour);
        }

        if ($newlyFiledLegs !== []) {
            $flight = $pirep->flight;

            foreach ($newlyFiledLegs as $legNumber) {
                TourLegCompleted::dispatch($tour, $pirep, $flight, $legNumber, $everyLegFiled);
            }
        }

        if ($everyLegFiled) {
            TourCompleted::dispatch($tour);
        }
    }

    /**
     * Point the tour at the PIREP the pilot has just opened, so the column is
     * populated while they are airborne rather than only after they file.
     */
    public function attachPirep(Pirep $pirep): void
    {
        if ($pirep->flight_id === null) {
            return;
        }

        $tour = $this->liveTourForFlight($pirep->user_id, $pirep->flight_id);
        if (!$tour instanceof UserTour) {
            return;
        }

        $tour->update(['pirep_id' => $pirep->id]);
        $this->renewAircraftHold($tour);
    }

    /**
     * Push the run's aircraft hold out to `tours.aircraft_hold_days` from now,
     * on leg activity. A hold that has lapsed is not revived: the pilot picks
     * an aircraft again.
     */
    public function renewAircraftHold(UserTour $tour): void
    {
        if ($tour->status !== TourStatus::InProgress || !$tour->aircraft instanceof Aircraft) {
            return;
        }

        $this->renewHold->handle($tour->aircraft, $tour, $this->aircraftHoldUntil());
    }

    /**
     * Give the run another aircraft: hold it for the pilot, free the one the run
     * held before, and put it on the run and every leg bid still open (a filed
     * leg's bid is gone already). Used when the pilot picks again after the
     * hold lapsed, and by the admin reassign.
     *
     * @throws BidExistsForAircraft when the aircraft is held for another pilot
     * @throws RefusedByAnotherLeg  when a leg still to fly does not accept it
     */
    public function reassignAircraft(UserTour $tour, Aircraft $aircraft): void
    {
        DB::transaction(function () use ($tour, $aircraft): void {
            $this->assertLegsAccept($this->legsToFly($tour), $aircraft, 'tours.errors.aircraft_not_on_leg');

            $previous = $tour->aircraft;

            $this->holdForRun($aircraft, $tour, $tour->user);

            if ($previous instanceof Aircraft && !$previous->is($aircraft)) {
                $this->releaseAircraft->handle($previous, $tour);
            }

            $tour->aircraft()->associate($aircraft);
            $tour->save();

            $changed = Bid::query()
                ->where('user_tour_id', $tour->id)
                ->update(['aircraft_id' => $aircraft->id, 'aircraft_released_at' => null]);

            if ($changed > 0) {
                UserBidsChanged::dispatch($tour->user_id);
            }
        });
    }

    /**
     * When a tour hold taken or renewed now lapses: `tours.aircraft_hold_days`
     * from now, or null when that setting is 0.
     */
    public function aircraftHoldUntil(): ?CarbonInterface
    {
        $days = max(0, (int) setting('tours.aircraft_hold_days', 7));

        return $days === 0 ? null : Carbon::now('UTC')->addDays($days);
    }

    /** The pilot gave up, was removed, or a leg failed to complete cleanly. */
    public function cancel(UserTour $tour): void
    {
        $this->finish($tour, TourStatus::Cancelled);
    }

    /** `bids.expire_time` swept the run up — nobody chose this one. */
    public function expire(UserTour $tour): void
    {
        $this->finish($tour, TourStatus::Expired);
    }

    /**
     * These flights are being deleted. An unflown leg among them leaves the run,
     * so the run can still finish. With nothing left to fly it is completed, or
     * cancelled when the pilot flew no leg at all.
     *
     * @param list<string> $flightIds
     */
    public function dropLegs(UserTour $tour, array $flightIds): void
    {
        DB::transaction(function () use ($tour, $flightIds): void {
            // Same lock order as finish()
            User::query()->whereKey($tour->user_id)->lockForUpdate()->first();
            $run = UserTour::query()->whereKey($tour->id)->lockForUpdate()->first();

            if ($run?->status !== TourStatus::InProgress) {
                return;
            }

            // A leg being flown right now stays, and counts when it is filed
            $flying = Pirep::query()
                ->where('user_id', $run->user_id)
                ->where('state', PirepState::IN_PROGRESS)
                ->whereIn('flight_id', $flightIds)
                ->pluck('flight_id')
                ->all();
            $gone = array_diff($flightIds, $flying);

            $unflown = fn (array $leg): bool => ($leg['pirep_id'] ?? null) === null;
            $legs = collect($run->legs)
                ->reject(fn (array $leg): bool => $unflown($leg) && in_array($leg['flight_id'], $gone, true))
                ->values();
            $next = $legs->first($unflown);

            if ($legs->isEmpty()) {
                $this->cancel($run);

                return;
            }

            $run->fill([
                'legs'           => $legs->all(),
                'legs_total'     => $legs->count(),
                'legs_completed' => $legs->takeUntil($unflown)->count(),
                'flight_id'      => $next['flight_id'] ?? null,
            ]);

            if ($next !== null) {
                $run->save();

                return;
            }

            $this->complete($run);
            TourCompleted::dispatch($run);

            // No PIREP follows to trigger the awards that count completed tours
            $pilot = $run->user;
            DB::afterCommit(fn () => rescue(fn () => event(new ProcessAward($pilot))));
        });
    }

    /**
     * Cancel the run this PIREP's leg belongs to. A terminal tour is left alone:
     * rejecting a PIREP from a tour that already completed changes nothing.
     */
    public function cancelForPirep(Pirep $pirep): void
    {
        if ($pirep->flight_id === null) {
            return;
        }

        $this->cancelForFlight($pirep->user_id, $pirep->flight_id);
    }

    /**
     * Same, by flight, for the caller that no longer has the PIREP's flight_id:
     * a diversion nulls it before anyone downstream can read it.
     */
    public function cancelForFlight(?int $userId, string $flightId): void
    {
        $tour = $this->liveTourForFlight($userId, $flightId);
        if ($tour instanceof UserTour) {
            $this->cancel($tour);
        }
    }

    /** Every live run this pilot holds, ended — used when the pilot is removed. */
    public function cancelLiveToursFor(User $user): void
    {
        UserTour::query()
            ->where('user_id', $user->id)
            ->where('status', TourStatus::InProgress)
            ->get()
            ->each(fn (UserTour $tour) => $this->cancel($tour));
    }

    /** The live tour holding `$flightId` in its roster, if the pilot is on one. */
    public function liveTourForFlight(?int $userId, string $flightId): ?UserTour
    {
        if ($userId === null) {
            return null;
        }

        // Reads the (user_id, status) index; a pilot holds at most a handful of
        // live runs, so the roster match happens in PHP rather than in JSON SQL.
        return UserTour::query()
            ->where('user_id', $userId)
            ->where('status', TourStatus::InProgress)
            ->get()
            ->first(fn (UserTour $tour): bool => collect($tour->legs ?? [])
                ->contains(fn (array $leg): bool => ($leg['flight_id'] ?? null) === $flightId));
    }

    /** Every leg left in the run is filed. */
    private function complete(UserTour $tour): void
    {
        $tour->status = TourStatus::Completed;
        $tour->completed_at = Carbon::now('UTC');
        $tour->flight_id = null;
        $tour->save();

        $this->releaseRunAircraft($tour);
    }

    /**
     * Drop what is left of a run and stamp its outcome. The row itself is kept,
     * progress and all — awards and pilot history read it later.
     */
    private function finish(UserTour $tour, TourStatus $status): void
    {
        if ($tour->status !== TourStatus::InProgress) {
            return;
        }

        DB::transaction(function () use ($tour, $status): void {
            // The pilot first, as PlaceBid does: picking an aircraft again
            // writes the run after locking a leg, and this locks the run before
            // the legs, so without it the two could deadlock.
            User::query()->whereKey($tour->user_id)->lockForUpdate()->first();

            // Re-read under a row lock: a pilot cancelling while the hourly
            // expiry sweeps the same run must not both get past the check above.
            $current = UserTour::query()->whereKey($tour->id)->lockForUpdate()->first();

            if ($current === null || $current->status !== TourStatus::InProgress) {
                return;
            }

            $bids = Bid::query()->where('user_tour_id', $tour->id)->with(['flight', 'user'])->get();

            foreach ($bids as $bid) {
                if ($bid->flight instanceof Flight && $bid->user instanceof User) {
                    $this->bidSvc->removeBid($bid->flight, $bid->user, announce: false);
                }
            }

            // A bid whose flight no longer resolves can't go through removeBid(),
            // and left behind it would hold an aircraft forever.
            Bid::query()->where('user_tour_id', $tour->id)->delete();

            // Once for the run, not once per leg
            if ($bids->isNotEmpty()) {
                UserBidsChanged::dispatch($tour->user_id);
            }

            // The aircraft last, as PlaceBid locks a leg's flight before the
            // aircraft: writing the aircraft before removeBid() locks the legs
            // could deadlock against it. The run's bids are gone by now, so
            // the hold cannot be handed to one of them; a leg in flight on the
            // aircraft takes it over (NextHolderForPilot).
            $this->releaseRunAircraft($current);

            $tour->status = $status;
            $tour->save();

            match ($status) {
                TourStatus::Cancelled => TourCancelled::dispatch($tour),
                TourStatus::Expired   => TourExpired::dispatch($tour),
                default               => null,
            };
        });
    }

    /**
     * The flights of the legs not filed yet, by leg number. A deleted flight
     * keeps its list, as it does when its PIREP is filed.
     *
     * @return Collection<int, Flight>
     */
    private function legsToFly(UserTour $tour): Collection
    {
        $numbers = collect($tour->legs)
            ->filter(fn (array $leg): bool => ($leg['pirep_id'] ?? null) === null)
            ->mapWithKeys(fn (array $leg, int $index): array => [$leg['flight_id'] => (int) ($leg['route_leg'] ?? $index + 1)]);

        return Flight::withTrashed()
            ->findMany($numbers->keys())
            ->keyBy(fn (Flight $flight): int => $numbers[$flight->id])
            ->sortKeys();
    }

    /**
     * With `operations.restrict_aircraft_to_flight` on, a PIREP accepts whatever
     * aircraft the pilot's bid on its flight holds. So the run may only hold an
     * aircraft that every leg still to fly accepts.
     *
     * @param Collection<int, Flight> $legs    by leg number
     * @param string                  $message what to say of the first leg that does not
     *
     * @throws RefusedByAnotherLeg
     */
    private function assertLegsAccept(Collection $legs, Aircraft $aircraft, string $message): void
    {
        if (!(bool) setting('operations.restrict_aircraft_to_flight', false)) {
            return;
        }

        $accepted = $this->fleets->forFlights($legs);

        foreach ($legs as $number => $leg) {
            if (!$accepted[(string) $leg->id]->accepts($aircraft)) {
                throw RefusedByAnotherLeg::withMessages([
                    'aircraftId' => __($message, ['leg' => $number, 'aircraft' => $aircraft->registration]),
                ]);
            }
        }
    }

    /**
     * @throws BidExistsForAircraft when the aircraft is held for another pilot
     */
    private function holdForRun(Aircraft $aircraft, UserTour $tour, ?User $pilot): void
    {
        try {
            $this->holdAircraft->handle($aircraft, $tour, $pilot, $this->aircraftHoldUntil());
        } catch (AircraftAlreadyHeld) {
            throw new BidExistsForAircraft($aircraft);
        }
    }

    private function releaseRunAircraft(UserTour $tour): void
    {
        $this->releaseAircraft->handleAllHeldBy($tour);
    }

    /**
     * The bid for the flight the caller named. Absent only when that leg has
     * already been flown and its bid consumed.
     *
     * @throws ValidationException
     */
    private function bidFor(User $user, Flight $flight): Bid
    {
        $bid = Bid::query()
            ->where('user_id', $user->id)
            ->where('flight_id', $flight->id)
            ->first();

        if ($bid instanceof Bid) {
            return $bid;
        }

        throw ValidationException::withMessages([
            'flightId' => __('tours.errors.leg_flown'),
        ]);
    }
}
