<?php

declare(strict_types=1);

namespace App\Features\AircraftHolds\Actions;

use App\Features\AircraftHolds\Enums\AircraftReleaseReason;
use App\Features\AircraftHolds\Events\AircraftReleased;
use App\Features\AircraftHolds\Queries\NextHolderForPilot;
use App\Features\AircraftHolds\Support\HoldWriter;
use App\Models\Aircraft;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Free an aircraft when its holder is done with it, or pass it on to the
 * pilot's next bid or flight plan on that aircraft so nobody else can slip in.
 * Does nothing when the aircraft is recorded against another holder, or none.
 */
final readonly class ReleaseAircraft
{
    public function __construct(
        private HoldWriter $writer,
        private NextHolderForPilot $nextHolder,
        private TransferAircraftHold $transfer,
    ) {}

    /**
     * @return bool true when the holder no longer holds the aircraft, freed or handed over
     */
    public function handle(Aircraft $aircraft, Model $holder): bool
    {
        $holderType = $holder->getMorphClass();
        $holderId = (string) $holder->getKey();

        $successor = $this->successorOf($aircraft, $holder);

        if ($successor !== null && $this->transfer->handle($aircraft, $holder, $successor['holder'], $successor['until'])) {
            return true;
        }

        $previous = $this->writer->replace(
            $aircraft,
            fn (Aircraft $current): bool => $current->held_by_type === $holderType && $current->held_by_id === $holderId,
            array_fill_keys(HoldWriter::COLUMNS, null),
        );

        if (!$previous instanceof Aircraft) {
            return false;
        }

        AircraftReleased::dispatch($aircraft, $holderType, $holderId, $previous->held_for_user_id, AircraftReleaseReason::Released);

        return true;
    }

    /**
     * Release every aircraft recorded against $holder. Found by holder, not
     * through a relation: that skips trashed aircraft, and the holder's
     * aircraft_id may have moved on since the hold was taken.
     */
    public function handleAllHeldBy(Model $holder, int|string|null $except = null): void
    {
        Aircraft::withTrashed()
            ->where('held_by_type', $holder->getMorphClass())
            ->where('held_by_id', (string) $holder->getKey())
            ->when($except !== null, fn (Builder $query): Builder => $query->whereKeyNot($except))
            ->get()
            ->each(fn (Aircraft $aircraft): bool => $this->handle($aircraft, $holder));
    }

    /**
     * @return array{holder: Model, until: CarbonInterface|null}|null
     */
    private function successorOf(Aircraft $aircraft, Model $holder): ?array
    {
        $current = $this->writer->read($aircraft);

        if ($current->held_for_user_id === null || !$current->isHeldBy($holder)) {
            return null;
        }

        return $this->nextHolder->for($aircraft, $current->held_for_user_id, $holder);
    }
}
