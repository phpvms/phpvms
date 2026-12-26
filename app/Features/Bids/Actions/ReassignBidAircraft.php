<?php

declare(strict_types=1);

namespace App\Features\Bids\Actions;

use App\Events\UserBidsChanged;
use App\Features\AircraftHolds\Actions\ReleaseAircraft;
use App\Features\AircraftHolds\Exceptions\AircraftAlreadyHeld;
use App\Features\Tour\Enums\TourStatus;
use App\Features\Tour\Models\UserTour;
use App\Features\Tour\TourService;
use App\Models\Aircraft;
use App\Models\Bid;
use App\Models\Flight;
use App\Models\User;
use App\Services\BidService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Give a bid another aircraft: an admin's fix when a pilot's aircraft is
 * unavailable. The new aircraft must be one the pilot could bid with, and the
 * old hold is released. A leg of a tour in progress moves the whole run.
 */
final readonly class ReassignBidAircraft
{
    public function __construct(
        private BidService $bids,
        private TourService $tours,
        private ReleaseAircraft $releaseAircraft,
    ) {}

    /**
     * @throws AircraftAlreadyHeld when the aircraft is held for another pilot
     * @throws ValidationException when the aircraft is not eligible for this pilot and flight
     */
    public function handle(Bid $bid, Aircraft $aircraft): Bid
    {
        return DB::transaction(function () use ($bid, $aircraft): Bid {
            $lockedUser = User::query()->whereKey($bid->user_id)->lockForUpdate()->firstOrFail();
            $lockedFlight = Flight::query()->whereKey($bid->flight_id)->lockForUpdate()->firstOrFail();
            $lockedAircraft = Aircraft::query()->whereKey($aircraft->id)->lockForUpdate()->firstOrFail();
            $lockedBid = Bid::query()->whereKey($bid->id)->lockForUpdate()->firstOrFail();

            $tour = $lockedBid->user_tour_id === null
                ? null
                : UserTour::query()
                    ->whereKey($lockedBid->user_tour_id)
                    ->where('status', TourStatus::InProgress)
                    ->first();

            // The whole run moves, so the aircraft must suit the leg it is on,
            // not the leg of the row the admin picked.
            $legFlight = $tour instanceof UserTour
                ? Flight::query()->find($tour->flight_id) ?? $lockedFlight
                : $lockedFlight;

            $this->bids->assertAircraftMayBeBid($legFlight, $lockedUser, $lockedAircraft);

            if ($tour instanceof UserTour) {
                $this->tours->reassignAircraft($tour, $lockedAircraft);

                return $lockedBid->refresh();
            }

            $previous = $lockedBid->aircraft;

            $lockedBid->aircraft()->associate($lockedAircraft);
            $lockedBid->aircraft_released_at = null;
            $lockedBid->save();

            $this->bids->holdAircraftForBid($lockedBid, $lockedAircraft);

            if ($previous instanceof Aircraft && !$previous->is($lockedAircraft)) {
                $this->releaseAircraft->handle($previous, $lockedBid);
            }

            UserBidsChanged::dispatch($lockedBid->user_id);

            return $lockedBid;
        }, 3);
    }
}
