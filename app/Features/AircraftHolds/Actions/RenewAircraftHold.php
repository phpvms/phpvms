<?php

declare(strict_types=1);

namespace App\Features\AircraftHolds\Actions;

use App\Features\AircraftHolds\Support\HoldWriter;
use App\Models\Aircraft;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * Move a live hold's expiry, for the holder that holds it. A lapsed hold is
 * not revived: take a new one with `HoldAircraft`.
 */
final readonly class RenewAircraftHold
{
    public function __construct(
        private HoldWriter $writer,
    ) {}

    /**
     * @param  CarbonInterface|null $until the new expiry, null for none
     * @return bool                 false when the holder no longer holds the aircraft
     */
    public function handle(Aircraft $aircraft, Model $holder, ?CarbonInterface $until): bool
    {
        return $this->writer->replace(
            $aircraft,
            fn (Aircraft $current): bool => $current->isHeldBy($holder),
            ['held_until' => $until],
        ) instanceof Aircraft;
    }
}
