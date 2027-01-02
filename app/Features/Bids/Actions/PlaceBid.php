<?php

declare(strict_types=1);

namespace App\Features\Bids\Actions;

use App\Enums\BundleType;
use App\Events\BidPlaced;
use App\Events\UserBidsChanged;
use App\Exceptions\BidExistsForAircraft;
use App\Exceptions\BidExistsForFlight;
use App\Exceptions\UserBidLimit;
use App\Features\Fleet\Queries\FleetResolver;
use App\Features\Hooks\Exceptions\DeniedByHook;
use App\Features\Hooks\Facades\Hooks;
use App\Features\Tour\Enums\TourStatus;
use App\Features\Tour\Exceptions\RefusedByAnotherLeg;
use App\Features\Tour\Models\UserTour;
use App\Features\Tour\TourService;
use App\Hooks\Gates\GatePlacingBid;
use App\Models\Aircraft;
use App\Models\Bid;
use App\Models\Flight;
use App\Models\User;
use App\Services\BidService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Place a bid for a pilot on a flight, optionally with an aircraft.
 *
 * The one place a bid is created, for the web, the API and Livewire, so the
 * `GatePlacingBid` gate cannot be bypassed. A tour flight starts the whole tour.
 * Repeating the same bid returns the existing one (and fills in an aircraft if
 * the bid had none).
 */
final readonly class PlaceBid
{
    public function __construct(
        private BidService $bids,
        private TourService $tours,
        private FleetResolver $fleets,
    ) {}

    /**
     * @throws DeniedByHook         when an addon gate refuses the bid
     * @throws UserBidLimit
     * @throws BidExistsForFlight
     * @throws BidExistsForAircraft
     * @throws RefusedByAnotherLeg  when a tour cannot take the aircraft because of a leg's fleet list
     * @throws ValidationException  when an aircraft is required, or not eligible
     */
    public function handle(Flight $flight, User $user, ?Aircraft $aircraft = null): Bid
    {
        $startsTour = $flight->bundle?->type === BundleType::Tour;

        // The gate guards bid creation only. A repeat for a bid the pilot already
        // holds (e.g. attaching an aircraft from OFP planning) is not a new bid,
        // so an addon rule such as "one bid at a time" must not refuse it.
        $heldBid = Bid::query()
            ->where('user_id', $user->id)
            ->where('flight_id', $flight->id)
            ->first();
        $holdsBid = $heldBid instanceof Bid;

        // Outside the row locks below, so addon code never holds them.
        if (!$holdsBid) {
            Hooks::gate(new GatePlacingBid($user, $flight, $aircraft, $startsTour))->authorize();
        }

        // A tour is bid as a unit, so the whole chain is created at once and the
        // bid handed back is still this flight's. A leg the pilot already holds
        // as part of a run is a repeat, handled below like any other.
        if ($startsTour && $heldBid?->user_tour_id === null) {
            $bid = $this->tours->start($flight, $user, $aircraft);

            $flight->refresh();

            return $this->bids->getBid($user, $bid->id) ?? $bid;
        }

        $bid = DB::transaction(function () use ($flight, $user, $aircraft): Bid {
            $lockedUser = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $lockedFlight = Flight::query()->whereKey($flight->id)->lockForUpdate()->firstOrFail();
            $lockedAircraft = $aircraft instanceof Aircraft
                ? Aircraft::query()->whereKey($aircraft->id)->lockForUpdate()->firstOrFail()
                : null;

            $existing = Bid::query()
                ->where('user_id', $lockedUser->id)
                ->where('flight_id', $lockedFlight->id)
                ->lockForUpdate()
                ->first();

            if ($existing instanceof Bid) {
                if ($existing->aircraft_id === null && $lockedAircraft instanceof Aircraft) {
                    $this->fillInAircraft($existing, $lockedFlight, $lockedUser, $lockedAircraft);
                }

                $this->bids->recomputeFlightBidState($lockedFlight);

                return $existing;
            }

            $this->bids->assertFlightMayBeBid($lockedFlight, $lockedUser);

            if (!(bool) setting('bids.allow_multiple_bids', false)
                && Bid::query()->where('user_id', $lockedUser->id)->exists()) {
                throw new UserBidLimit($lockedUser);
            }

            if ((bool) setting('bids.disable_flight_on_bid', false)
                && Bid::query()->where('flight_id', $lockedFlight->id)->exists()) {
                throw new BidExistsForFlight($lockedFlight);
            }

            if ((bool) setting('operations.block_aircraft', false) && $lockedAircraft === null) {
                throw ValidationException::withMessages([
                    'aircraftId' => __('bids.select_eligible_aircraft'),
                ]);
            }

            if ($lockedAircraft instanceof Aircraft) {
                $this->bids->assertAircraftMayBeBid($lockedFlight, $lockedUser, $lockedAircraft);
            }

            $created = Bid::query()->create([
                'user_id'     => $lockedUser->id,
                'flight_id'   => $lockedFlight->id,
                'aircraft_id' => $lockedAircraft?->id,
            ]);

            if ($lockedAircraft instanceof Aircraft) {
                $this->bids->holdAircraftForBid($created, $lockedAircraft);
            }

            $this->bids->recomputeFlightBidState($lockedFlight);
            UserBidsChanged::dispatch($lockedUser->id);

            return $created;
        }, 3);

        // After the commit, so a listener never sees a bid that rolls back.
        if ($bid->wasRecentlyCreated) {
            BidPlaced::dispatch($bid);
        }

        $flight->refresh();

        return $this->bids->getBid($user, $bid->id) ?? $bid;
    }

    /**
     * Give a bid that has no aircraft (none chosen yet, or released) the one the
     * pilot picked. A leg of a run in progress moves the whole run to it.
     *
     * @throws BidExistsForAircraft
     * @throws RefusedByAnotherLeg
     * @throws ValidationException
     */
    private function fillInAircraft(Bid $bid, Flight $flight, User $user, Aircraft $aircraft): void
    {
        $tour = $bid->user_tour_id === null
            ? null
            : UserTour::query()
                ->whereKey($bid->user_tour_id)
                ->where('status', TourStatus::InProgress)
                ->first();

        // A tour bid moves the whole run, so check against the leg it is on.
        $leg = $tour instanceof UserTour ? Flight::query()->find($tour->flight_id) ?? $flight : $flight;

        try {
            $this->bids->assertAircraftMayBeBid($leg, $user, $aircraft);
        } catch (ValidationException $validationException) {
            throw $leg->is($flight) || $this->fleets->forFlight($leg)->accepts($aircraft)
                ? $validationException
                : RefusedByAnotherLeg::withMessages($validationException->errors());
        }

        if ($tour instanceof UserTour) {
            $this->tours->reassignAircraft($tour, $aircraft);
            $bid->refresh();

            return;
        }

        $bid->aircraft()->associate($aircraft);
        $bid->aircraft_released_at = null;
        $bid->save();

        $this->bids->holdAircraftForBid($bid, $aircraft);
        UserBidsChanged::dispatch($bid->user_id);
    }
}
