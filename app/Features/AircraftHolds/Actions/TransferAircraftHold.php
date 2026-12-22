<?php

declare(strict_types=1);

namespace App\Features\AircraftHolds\Actions;

use App\Features\AircraftHolds\Enums\AircraftReleaseReason;
use App\Features\AircraftHolds\Events\AircraftHeld;
use App\Features\AircraftHolds\Events\AircraftReleased;
use App\Features\AircraftHolds\Support\HoldWriter;
use App\Models\Aircraft;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * Hand a live hold from one holder to another in one write, e.g. a bid or
 * flight plan to its PIREP. The pilot it is held for stays the same.
 */
final readonly class TransferAircraftHold
{
    public function __construct(
        private HoldWriter $writer,
    ) {}

    /**
     * @param  CarbonInterface|null $until the new holder's expiry, null for none
     * @return bool                 false when $from does not hold the aircraft
     */
    public function handle(Aircraft $aircraft, Model $from, Model $to, ?CarbonInterface $until = null): bool
    {
        $toType = $to->getMorphClass();
        $toId = (string) $to->getKey();

        $previous = $this->writer->replace(
            $aircraft,
            fn (Aircraft $current): bool => $current->isHeldBy($from),
            ['held_by_type' => $toType, 'held_by_id' => $toId, 'held_until' => $until],
        );

        if (!$previous instanceof Aircraft) {
            return false;
        }

        AircraftHeld::dispatch($aircraft, $toType, $toId, $previous->held_for_user_id, $until);
        AircraftReleased::dispatch(
            $aircraft,
            $from->getMorphClass(),
            (string) $from->getKey(),
            $previous->held_for_user_id,
            AircraftReleaseReason::Transferred,
        );

        return true;
    }
}
