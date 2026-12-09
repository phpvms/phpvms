<?php

declare(strict_types=1);

namespace App\Features\AircraftHolds\Actions;

use App\Features\AircraftHolds\Enums\AircraftReleaseReason;
use App\Features\AircraftHolds\Events\AircraftHeld;
use App\Features\AircraftHolds\Events\AircraftReleased;
use App\Features\AircraftHolds\Exceptions\AircraftAlreadyHeld;
use App\Features\AircraftHolds\Support\HoldWriter;
use App\Models\Aircraft;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * Hold an aircraft for a holder (a bid, flight plan, PIREP, tour run or any
 * module model), optionally for a pilot and until a time.
 *
 * Succeeds when the aircraft is free or its hold has expired, when this holder
 * already holds it (updating the pilot and expiry), or when it is held for the
 * same pilot (the new holder takes it over). A holder replaced this way gets
 * `AircraftReleased` (transferred, or expired).
 */
final readonly class HoldAircraft
{
    public function __construct(
        private HoldWriter $writer,
    ) {}

    /**
     * @return bool false when aircraft blocking is off and nothing was held
     *
     * @throws AircraftAlreadyHeld when someone else holds it
     */
    public function handle(Aircraft $aircraft, Model $holder, ?User $forUser = null, ?CarbonInterface $until = null): bool
    {
        if (!(bool) setting('operations.block_aircraft', false)) {
            return false;
        }

        $holderType = $holder->getMorphClass();
        $holderId = (string) $holder->getKey();
        $forUserId = $forUser?->id;

        $previous = $this->writer->replace(
            $aircraft,
            function (Aircraft $current) use ($holderType, $holderId, $forUserId): bool {
                if (!$current->isHeld()
                    || $this->isSameHolder($current, $holderType, $holderId)
                    || ($forUserId !== null && $current->held_for_user_id === $forUserId)) {
                    return true;
                }

                throw new AircraftAlreadyHeld($current);
            },
            [
                'held_by_type'     => $holderType,
                'held_by_id'       => $holderId,
                'held_for_user_id' => $forUserId,
                'held_until'       => $until,
            ],
        );

        if (!$previous instanceof Aircraft) {
            throw new AircraftAlreadyHeld($this->writer->read($aircraft));
        }

        AircraftHeld::dispatch($aircraft, $holderType, $holderId, $forUserId, $until);

        if ($previous->held_by_type !== null && !$this->isSameHolder($previous, $holderType, $holderId)) {
            AircraftReleased::dispatch(
                $aircraft,
                $previous->held_by_type,
                (string) $previous->held_by_id,
                $previous->held_for_user_id,
                $previous->isHeld() ? AircraftReleaseReason::Transferred : AircraftReleaseReason::Expired,
            );
        }

        return true;
    }

    private function isSameHolder(Aircraft $aircraft, string $holderType, string $holderId): bool
    {
        return $aircraft->held_by_type === $holderType && $aircraft->held_by_id === $holderId;
    }
}
