<?php

declare(strict_types=1);

namespace App\Support;

use App\Features\Fleet\Queries\FleetResolver;
use App\Models\Aircraft;
use App\Models\Flight;
use App\Models\User;
use DB;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;

final readonly class SubfleetAccessPolicy
{
    public bool $rankRestricted;

    public bool $typeRatingRestricted;

    public bool $restrictToDepartureAirport;

    public bool $blockBookedAircraft;

    public function __construct(
        public User $user,
        public ?Flight $flight = null,
    ) {
        $this->rankRestricted = (bool) setting('operations.restrict_aircraft_to_rank', false);
        $this->typeRatingRestricted = (bool) setting('operations.restrict_aircraft_to_typerating', false);
        $this->restrictToDepartureAirport = (bool) setting('operations.only_aircraft_at_dpt_airport', false);
        $this->blockBookedAircraft = (bool) setting('operations.block_aircraft', false);
    }

    /**
     * Apply the rank + type-rating intersection to a Subfleet query.
     * No constraints are added when both restriction settings are off.
     */
    public function applyToSubfleets(Builder $query): Builder
    {
        if ($this->rankRestricted) {
            $query->whereExists(function (QueryBuilder $sub): void {
                $sub->select(DB::raw(1))
                    ->from('subfleet_rank')
                    ->whereColumn('subfleet_rank.subfleet_id', 'subfleets.id')
                    ->where('subfleet_rank.rank_id', $this->user->rank_id);
            });
        }

        if ($this->typeRatingRestricted) {
            $query->whereExists(function (QueryBuilder $sub): void {
                $sub->select(DB::raw(1))
                    ->from('typerating_subfleet')
                    ->join(
                        'typerating_user',
                        'typerating_user.typerating_id',
                        '=',
                        'typerating_subfleet.typerating_id'
                    )
                    ->whereColumn('typerating_subfleet.subfleet_id', 'subfleets.id')
                    ->where('typerating_user.user_id', $this->user->id);
            });
        }

        return $query;
    }

    /**
     * Apply subfleet, flight list, departure-airport, and aircraft-hold constraints to an
     * Aircraft query. The flight ones need a flight.
     *
     * @param  Builder<Aircraft> $query
     * @param  int|null          $bookedId an aircraft to allow although the flight's list does not
     * @return Builder<Aircraft>
     */
    public function applyToAircraft(Builder $query, ?int $bookedId = null): Builder
    {
        $query->whereHas('subfleet', fn (Builder $sub): Builder => $this->applyToSubfleets($sub));

        if ($this->flight instanceof Flight) {
            $acceptance = app(FleetResolver::class)->forFlight($this->flight);

            $query->where(fn (Builder $accepted): Builder => $accepted
                ->where(fn (Builder $listed): Builder => $acceptance->constrainAircraft($listed))
                ->when($bookedId !== null, fn (Builder $booked): Builder => $booked->orWhere($booked->qualifyColumn('id'), $bookedId)));

            if ($this->restrictToDepartureAirport) {
                $query->where('aircraft.airport_id', $this->flight->dpt_airport_id);
            }
        }

        if ($this->blockBookedAircraft) {
            $query->availableTo($this->user);
        }

        return $query;
    }
}
