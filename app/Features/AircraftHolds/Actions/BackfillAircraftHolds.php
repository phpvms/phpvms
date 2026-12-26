<?php

declare(strict_types=1);

namespace App\Features\AircraftHolds\Actions;

use App\Enums\PirepState;
use App\Events\UserBidsChanged;
use App\Features\AircraftHolds\Exceptions\AircraftAlreadyHeld;
use App\Features\AircraftHolds\Support\HoldWriter;
use App\Features\Tour\Enums\TourStatus;
use App\Features\Tour\Models\UserTour;
use App\Features\Tour\TourService;
use App\Models\Aircraft;
use App\Models\Bid;
use App\Models\Pirep;
use App\Models\SimBrief;
use App\Services\BidService;
use App\Services\SimBriefService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Brings the recorded holds in line with the bids, tours, flight plans and
 * flights already in the database, for a site turning aircraft blocking on.
 *
 * First it clears holds whose holder is gone or finished. Then it takes holds
 * for in-progress PIREPs (skipping those abandoned past the live-flight
 * window), in-progress tours, bids and unused flight plans, in that order and
 * oldest first within each. A bid or tour that loses its
 * aircraft to an earlier one has the aircraft cleared and marked released.
 * Safe to run again.
 */
final readonly class BackfillAircraftHolds
{
    public function __construct(
        private HoldWriter $writer,
        private HoldAircraft $holdAircraft,
        private BidService $bids,
        private SimBriefService $simBriefs,
        private TourService $tours,
        private int $chunkSize = 500,
    ) {}

    /**
     * @return array{held: int, cleared: int}
     */
    public function handle(): array
    {
        if (!(bool) setting('operations.block_aircraft', false)) {
            return ['held' => 0, 'cleared' => 0];
        }

        $cleared = $this->clearStaleHolds();
        $held = $this->holdPireps() + $this->holdTours() + $this->holdBids() + $this->holdOfps();

        return ['held' => $held, 'cleared' => $cleared];
    }

    private function clearStaleHolds(): int
    {
        $cleared = 0;

        $this->eachInOrder(Aircraft::withTrashed()->whereNotNull('held_by_type')->orderBy('id'), function (Aircraft $aircraft) use (&$cleared): void {
            if (!$this->isStale($aircraft)) {
                return;
            }

            $expected = Arr::only($aircraft->getRawOriginal(), HoldWriter::COLUMNS);
            $none = array_fill_keys(HoldWriter::COLUMNS, null);

            if ($this->writer->compareAndSet($aircraft, $expected, $none)) {
                $cleared++;
            }
        });

        return $cleared;
    }

    /**
     * Walk the rows the query matches in its own order, without paging by
     * offset: the callbacks change the columns the queries filter on, so rows
     * would drop out of the result and a later page would skip unprocessed
     * ones. The ids are read first, then the rows are loaded chunk by chunk.
     *
     * @template TModel of Model
     *
     * @param Builder<TModel>        $query
     * @param callable(TModel): void $callback
     */
    private function eachInOrder(Builder $query, callable $callback): void
    {
        $ids = (clone $query)->pluck($query->getModel()->getKeyName());

        foreach ($ids->chunk($this->chunkSize) as $chunk) {
            foreach ((clone $query)->whereKey($chunk->all())->get() as $model) {
                $callback($model);
            }
        }
    }

    private function isStale(Aircraft $aircraft): bool
    {
        $class = (string) $aircraft->held_by_type;

        if (!class_exists($class) || !is_subclass_of($class, Model::class)) {
            return true;
        }

        $holder = $class::query()->find($aircraft->held_by_id);

        return match (true) {
            !$holder instanceof Model   => true,
            $holder instanceof SimBrief => $holder->pirep_id !== null,
            $holder instanceof Pirep    => $holder->state !== PirepState::IN_PROGRESS,
            $holder instanceof UserTour => $holder->status !== TourStatus::InProgress,
            default                     => false,
        };
    }

    private function holdPireps(): int
    {
        $held = 0;

        $abandonedBefore = $this->abandonedFlightCutoff();

        $this->eachInOrder(Pirep::query()
            ->where('state', PirepState::IN_PROGRESS)
            ->whereNotNull('aircraft_id')
            ->when($abandonedBefore instanceof Carbon, fn (Builder $query): Builder => $query->where('updated_at', '>=', $abandonedBefore))
            ->with('user')
            ->orderBy('created_at')->orderBy('id'),
            function (Pirep $pirep) use (&$held): void {
                $aircraft = Aircraft::find($pirep->aircraft_id);
                if (!$aircraft instanceof Aircraft || $aircraft->isHeldBy($pirep)) {
                    return;
                }

                try {
                    $this->holdAircraft->handle($aircraft, $pirep, $pirep->user);
                    $held++;
                } catch (AircraftAlreadyHeld) {
                    $this->logConflict($aircraft, $pirep);
                }
            });

        return $held;
    }

    /**
     * PIREPs not updated since this time are abandoned, so they get no hold
     * ranked ahead of live tours and bids: the `pireps.tombstone_time` window
     * RemoveExpiredLiveFlights uses, applied to paused flights too, which it
     * never removes. Null when that setting is 0 and nothing counts as abandoned.
     */
    private function abandonedFlightCutoff(): ?Carbon
    {
        $hours = (int) setting('pireps.tombstone_time', 0);

        return $hours > 0 ? Carbon::now('UTC')->subHours($hours) : null;
    }

    private function holdTours(): int
    {
        $held = 0;

        $this->eachInOrder(UserTour::query()
            ->where('status', TourStatus::InProgress)
            ->whereNotNull('aircraft_id')
            ->with('user')
            ->orderBy('started_at')->orderBy('id'),
            function (UserTour $run) use (&$held): void {
                $aircraft = Aircraft::find($run->aircraft_id);
                if (!$aircraft instanceof Aircraft) {
                    return;
                }

                if ($aircraft->isHeldBy($run)) {
                    return;
                }

                try {
                    $this->holdAircraft->handle($aircraft, $run, $run->user, $this->tours->aircraftHoldUntil());
                    $held++;
                } catch (AircraftAlreadyHeld) {
                    $this->logConflict($aircraft, $run);
                    $this->releaseTour($run);
                }
            });

        return $held;
    }

    private function holdBids(): int
    {
        $held = 0;

        $this->eachInOrder(Bid::query()
            ->whereNotNull('aircraft_id')
            ->with('user')
            ->orderBy('created_at')->orderBy('id'),
            function (Bid $bid) use (&$held): void {
                $aircraft = Aircraft::find($bid->aircraft_id);
                if (!$aircraft instanceof Aircraft || $aircraft->isHeldBy($bid)) {
                    return;
                }

                try {
                    $this->bids->holdAircraftForBid($bid, $aircraft);
                } catch (AircraftAlreadyHeld) {
                    $this->logConflict($aircraft, $bid);
                    $this->releaseBids(Bid::query()->whereKey($bid->getKey()));

                    return;
                }

                if ($aircraft->refresh()->isHeldBy($bid)) {
                    $held++;
                }
            });

        return $held;
    }

    private function holdOfps(): int
    {
        $held = 0;

        $this->eachInOrder(SimBrief::query()
            ->whereNull('pirep_id')
            ->whereNotNull('aircraft_id')
            ->with('user')
            ->orderBy('created_at')->orderBy('id'),
            function (SimBrief $ofp) use (&$held): void {
                $aircraft = Aircraft::find($ofp->aircraft_id);
                if (!$aircraft instanceof Aircraft || $aircraft->isHeldBy($ofp)) {
                    return;
                }

                if ($aircraft->isHeld() && $aircraft->held_for_user_id === $ofp->user_id) {
                    return;
                }

                try {
                    $this->holdAircraft->handle($aircraft, $ofp, $ofp->user, $this->simBriefs->ofpHoldUntil($ofp));
                    $held++;
                } catch (AircraftAlreadyHeld) {
                    $this->logConflict($aircraft, $ofp);
                }
            });

        return $held;
    }

    /**
     * Take the aircraft off the run and every leg bid of it.
     */
    private function releaseTour(UserTour $run): void
    {
        DB::transaction(function () use ($run): void {
            $this->releaseBids(Bid::query()->where('user_tour_id', $run->getKey()));

            $run->forceFill(['aircraft_id' => null])->save();
        });
    }

    /**
     * @param Builder<Bid> $bids
     */
    private function releaseBids(Builder $bids): void
    {
        // Read first: after the update the query may no longer match its rows
        $userIds = (clone $bids)->pluck('user_id')->unique();

        $bids->update(['aircraft_id' => null, 'aircraft_released_at' => Carbon::now('UTC')]);

        foreach ($userIds as $userId) {
            UserBidsChanged::dispatch($userId);
        }
    }

    private function logConflict(Aircraft $aircraft, Model $holder): void
    {
        Log::info('Aircraft hold backfill: aircraft is held by another pilot, no hold taken', [
            'aircraft_id' => $aircraft->getKey(),
            'holder_type' => $holder->getMorphClass(),
            'holder_id'   => (string) $holder->getKey(),
        ]);
    }
}
