<?php

declare(strict_types=1);

namespace App\Features\AircraftHolds\Actions;

use App\Features\AircraftHolds\Enums\AircraftReleaseReason;
use App\Features\AircraftHolds\Events\AircraftReleased;
use App\Features\AircraftHolds\Support\HoldWriter;
use App\Models\Aircraft;
use Illuminate\Database\Eloquent\Model;

/**
 * Free an aircraft when its holder is done with it. Does nothing when the
 * aircraft is recorded against another holder, or none.
 */
final readonly class ReleaseAircraft
{
    public function __construct(
        private HoldWriter $writer,
    ) {}

    /**
     * @return bool true when it released the aircraft
     */
    public function handle(Aircraft $aircraft, Model $holder): bool
    {
        $holderType = $holder->getMorphClass();
        $holderId = (string) $holder->getKey();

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
}
