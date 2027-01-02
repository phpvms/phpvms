<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\Service;
use App\Models\Fare;
use App\Models\Flight;
use App\Models\Pirep;
use App\Models\PirepFare;
use App\Models\Subfleet;
use App\Support\FareOverride;
use App\Support\Units\Distance;
use Exception;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

class FareService extends Service
{
    public function __construct(private readonly GeoService $geoSvc) {}

    /**
     * Save the list of fares, reconcile the proper pricing and save it to the PIREP.
     * Get the fares that have been filled out for the PIREP, and then get the fares for
     * the flight and subfleet. Then merge them together, and return the final list of:
     *
     *      count       = number of pax
     *      price       = how much each pax unit paid
     *      capacity    = max number of pax units
     *
     * If count > capacity, count will be adjusted to capacity
     *
     * @param PirepFare[] $fares
     *
     * @throws Exception
     */
    public function saveToPirep(Pirep $pirep, array $fares): void
    {
        if ($fares === []) {
            return;
        }

        // Remove all the previous fares
        PirepFare::where('pirep_id', $pirep->id)->delete();

        $fares = collect($fares);
        Log::info('Finance: PIREP: '.$pirep->id.', flight fares: ', $fares->toArray());

        // Read the original fare and get this information from it
        $pirep->loadMissing('flight.fares', 'aircraft.subfleet.fares');

        $auto_price = (bool) setting('fares.auto_price', false);

        $all_fares = $this->getAllFares($pirep->flight, $pirep->aircraft->subfleet);
        $all_fares->map(function (Fare $fare, int $_) use ($fares, $pirep, $auto_price): void {
            /**
             * See if there's match with the provided fares, so we can copy the information over
             *
             * @var ?PirepFare $pirep_fare
             */
            $pirep_fare = $fares->where('fare_id', $fare->id)->first();

            if (!$pirep_fare) {
                Log::info('Finance: PIREP: '.$pirep->id.', original fare not found', $fare->toArray());

                return;
            }

            Log::info('Finance: PIREP: '.$pirep->id.', fare count: '.$pirep_fare);

            $pirep_fare->pirep_id = $pirep->id;
            $pirep_fare->code = $fare->code;
            $pirep_fare->name = $fare->name;
            $pirep_fare->type = $fare->type;

            // Only copy over fields which don't already have values

            if (empty($pirep_fare->capacity)) {
                $pirep_fare->capacity = $fare->capacity;
            }

            // Never more than there are seats
            if (!empty($pirep_fare->capacity)) {
                $pirep_fare->count = min($pirep_fare->count, $pirep_fare->capacity);
            }

            // When auto pricing is enabled, the computed price is the source of
            // truth and always replaces the reconciled/configured price.
            if ($auto_price) {
                $pirep_fare->price = $this->getAutoPrice($pirep, $fare);
            } elseif (empty($pirep_fare->price)) {
                $pirep_fare->price = $fare->price;
            }

            if (empty($pirep_fare->cost)) {
                $pirep_fare->cost = $fare->cost;
            }

            $pirep_fare->fare_id = null; // Remove the index to it
        });

        // Save all of the fares; they might have been modded above, or from the caller
        // (e.g, if it was edited on the admin page)
        foreach ($fares as $fare) {
            $fare->save();
        }
    }

    /**
     * Determine the correct fares to use between a subfleet and flight. You probably aren't
     * looking to call this one directly, but instead, call getReconciledFaresForFlight()
     *
     * @param  ?Collection<int, Fare> $subfleet_fares The fare for a subfleet
     * @param  ?Collection<int, Fare> $flight_fares   The fares on a flight
     * @return Collection<int, Fare>  Collection of Fare
     */
    public function getFareWithOverrides(?Collection $subfleet_fares, ?Collection $flight_fares): Collection
    {
        /**
         * Make sure we've got something in terms of fares on the subfleet or the flight
         */
        if ((!$subfleet_fares instanceof Collection || $subfleet_fares->isEmpty()) && (!$flight_fares instanceof Collection || $flight_fares->isEmpty())) {
            return collect();
        }

        /**
         * Check to see if there are any subfleet fares. This might only have fares on the
         * flight, no matter how rare that might be
         */
        if (!$subfleet_fares instanceof Collection || count($subfleet_fares) === 0) {
            return $flight_fares->map(fn (Fare $fare, int $_): Fare => $this->getFareWithPivot($fare, $fare->pivot));
        }

        /**
         * Key the flight fares by their fare ID once, up front. Otherwise every subfleet
         * fare would linearly scan the whole flight fare collection looking for its
         * override, which is O(subfleet_fares x flight_fares) per subfleet.
         *
         * The flight_fare pivot is keyed on (flight_id, fare_id), so there can only ever
         * be one row per fare and keying can't drop an override.
         */
        $flight_fares_by_id = $flight_fares->keyBy('id');

        return $subfleet_fares->map(function (Fare $sf_fare, int $_) use ($flight_fares_by_id): Fare {
            /**
             * Get the fare, using the subfleet's pivot values. This will return
             * the fares with all the costs, etc, that are overridden for the given subfleet
             */
            $fare = $this->getFareWithPivot($sf_fare, $sf_fare->pivot);

            /**
             * Now, using the fares that have already been used from the subfleet
             * now pass those fares in for the flight to override.
             *
             * First look to see that there actually is an override for that fare that's on
             * the flight
             */
            $flight_fare = $flight_fares_by_id->get($fare->id);
            if ($flight_fare === null) {
                return $fare;
            }

            /**
             * Found an override on the flight for the given fare. Check to see if we
             * have values there that can be used to override or act as a pivot
             */
            $fare = $this->getFareWithPivot($fare, $flight_fare->pivot);

            /**
             * Finally return the fare that we have, it should have gone through the
             * multiple levels of reconciliation that were required
             */
            return $fare;
        });
    }

    /**
     * This will return the flight but all of the subfleets will have the corrected fares with the
     * right amounts based on the pivots, and with the correct "inheritence" for the flights
     */
    public function getReconciledFaresForFlight(Flight $flight): Flight
    {
        $flight->loadMissing('subfleets.fares', 'fares');
        $subfleets = $flight->subfleets;
        $flight_fares = $flight->fares;

        /**
         * @var Subfleet $subfleet
         */
        foreach ($subfleets as $subfleet) {
            $subfleet->setRelation('fares', $this->getFareWithOverrides($subfleet->fares, $flight_fares));
        }

        // @phpstan-ignore-next-line
        $flight->subfleets = $subfleets;

        return $flight;
    }

    /**
     * Get the fares for a particular flight, with the subfleet that is in use being passed in
     */
    public function getAllFares(?Flight $flight, ?Subfleet $subfleet): Collection
    {
        if ($flight instanceof Flight) {
            $flight->loadMissing('fares');
        }

        $subfleet->loadMissing('fares');

        $flight_fares = $flight instanceof Flight ? $flight->fares : collect();

        if (!$subfleet instanceof Subfleet) {
            throw new InvalidArgumentException('Subfleet argument missing');
        }

        return $this->getFareWithOverrides($subfleet->fares, $flight_fares);
    }

    /**
     * Get a fare with the proper prices/costs populated in the pivot
     */
    public function getFares(Fare $fare): Fare
    {
        return $this->getFareWithPivot($fare, $fare->pivot);
    }

    /**
     * Get the correct price of something supplied with the correct pivot
     */
    public function getFareWithPivot(Fare $fare, Pivot $pivot): Fare
    {
        $price = FareOverride::fromPivot($pivot, 'price');
        if ($price instanceof FareOverride) {
            $fare->price = $price->applyTo((float) $fare->price);
        }

        $cost = FareOverride::fromPivot($pivot, 'cost');
        if ($cost instanceof FareOverride) {
            $fare->cost = $cost->applyTo((float) $fare->cost);
        }

        // Rounded first: 115% of 200 seats is 229.99999999999997 in floating point.
        $capacity = FareOverride::fromPivot($pivot, 'capacity');
        if ($capacity instanceof FareOverride) {
            $fare->capacity = (int) floor(round($capacity->applyTo((float) $fare->capacity), 4));
        }

        // Auto-price inputs are absolute values only (no percentage overrides).
        // The `?? null` guards pivots that don't carry these columns (e.g. the
        // flight_fare pivot), which then leaves the fare's own value in place.
        if (filled($pivot->base_price ?? null)) {
            $fare->base_price = (float) $pivot->base_price;
        }

        if (filled($pivot->per_nm ?? null)) {
            $fare->per_nm = (float) $pivot->per_nm;
        }

        if (filled($pivot->multiplier ?? null)) {
            $fare->multiplier = (float) $pivot->multiplier;
        }

        // $fare->notes = '';
        $fare->active = true;

        return $fare;
    }

    /**
     * Compute the automatic price for a fare on a given PIREP:
     *
     *      price = (base_price + distance_nm × per_nm) × multiplier × low_cost_factor
     *
     * The fare passed in should already be reconciled (subfleet overrides
     * applied via getFareWithPivot), so its base_price/per_nm/multiplier
     * reflect any per-subfleet overrides. The result is clamped to >= 0.
     */
    public function getAutoPrice(Pirep $pirep, Fare $fare): float
    {
        $distance = $this->resolveDistanceNm($pirep);

        $base = (float) ($fare->base_price ?? 0);
        $per_nm = (float) ($fare->per_nm ?? 0);
        $multiplier = (float) ($fare->multiplier ?? 1);

        $low_cost_factor = 1.0;
        if ($pirep->airline?->low_cost) {
            $low_cost_factor = (float) setting('fares.low_cost_multiplier', 1);
        }

        $price = ($base + $distance * $per_nm) * $multiplier * $low_cost_factor;

        return round(max(0, $price), 2);
    }

    /**
     * Resolve the distance (in nautical miles) used for auto pricing: the
     * great-circle distance between the PIREP's departure and arrival
     * airports, falling back to the PIREP's recorded distance when the
     * airports lack usable coordinates. Works for free flights too, since it
     * never depends on a scheduled Flight record.
     */
    private function resolveDistanceNm(Pirep $pirep): float
    {
        $pirep->loadMissing('dpt_airport', 'arr_airport');

        if ($pirep->dpt_airport && $pirep->arr_airport) {
            $nm = $this->geoSvc->airportDistance($pirep->dpt_airport, $pirep->arr_airport);
            if ($nm !== null) {
                return $nm;
            }
        }

        $distance = $pirep->distance;
        if ($distance instanceof Distance) {
            return (float) ($distance->toUnit('nmi') ?? 0);
        }

        return (float) ($distance ?? 0);
    }

    /**
     * Return all the fares for an aircraft. check the pivot
     * table to see if the price/cost/capacity has been overridden
     * and return the correct amounts.
     */
    public function getForSubfleet(Subfleet $subfleet): Collection
    {
        $subfleet->loadMissing('fares');

        return $subfleet->fares->map(fn (Fare $fare): Fare => $this->getFares($fare));
    }

    /**
     * Attach a fare to a flight
     *
     * @param array<string, mixed> $override price, cost and capacity take a number or text such as "50%"
     */
    public function setForFlight(Flight $flight, Fare $fare, array $override = []): Flight
    {
        Log::info('Setting fare "'.$fare->name.'" to flight "'.$flight->ident.'"');

        $flight->fares()->syncWithoutDetaching([$fare->id]);

        // modify any pivot values?
        if ($override !== []) {
            $flight->fares()->updateExistingPivot($fare->id, FareOverride::toColumns($override));
        }

        $flight->save();
        $flight->refresh();

        return $flight;
    }

    public function delFareFromFlight(Flight $flight, Fare $fare): Flight
    {
        Log::info('Removing fare "'.$fare->name.'" to flight "'.$flight->ident.'"');

        $flight->fares()->detach($fare->id);
        $flight->refresh();

        return $flight;
    }

    /**
     * Attach a fare to a subfleet
     *
     * @param array<string, mixed> $override price, cost and capacity take a number or text such as "50%"
     */
    public function setForSubfleet(Subfleet $subfleet, Fare $fare, array $override = []): Subfleet
    {
        Log::info('Setting fare "'.$fare->name.'" to subfleet "'.$subfleet->name.'"');

        $subfleet->fares()->syncWithoutDetaching([$fare->id]);

        // modify any pivot values?
        if ($override !== []) {
            $subfleet->fares()->updateExistingPivot($fare->id, FareOverride::toColumns($override));
        }

        $subfleet->save();
        $subfleet->refresh();

        return $subfleet;
    }

    /**
     * Delete the fare from a subfleet
     */
    public function delFareFromSubfleet(Subfleet &$subfleet, Fare &$fare): Subfleet
    {
        Log::info('Removing fare "'.$fare->name.'" from subfleet "'.$subfleet->name.'"');

        $subfleet->fares()->detach($fare->id);
        $subfleet->refresh();

        return $subfleet;
    }

    /**
     * Get the fares for a PIREP, this just returns the PirepFare
     * model which includes the counts for that particular fare
     */
    public function getForPirep(Pirep $pirep): Collection
    {
        return PirepFare::where('pirep_id', $pirep->id)->get();
    }
}
