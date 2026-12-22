<?php

declare(strict_types=1);

namespace App\Features\AircraftHolds\Actions;

use App\Features\AircraftHolds\Enums\AircraftReleaseReason;
use App\Features\AircraftHolds\Events\AircraftReleased;
use App\Features\AircraftHolds\Support\HoldWriter;
use App\Models\Aircraft;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Free an aircraft whoever holds it. Super admin only: `Gate::before` grants
 * the super admin everything, so this is checked by role, not by a policy.
 */
final readonly class ForceReleaseAircraft
{
    public function __construct(
        private HoldWriter $writer,
    ) {}

    /**
     * @throws AuthorizationException unless $actingUser is the super admin
     */
    public function handle(Aircraft $aircraft, User $actingUser): void
    {
        if (!$actingUser->hasRole(Role::superAdminName())) {
            throw new AuthorizationException('Only the super admin can release an aircraft hold.');
        }

        $previous = $this->writer->replace(
            $aircraft,
            fn (Aircraft $current): bool => $current->held_by_type !== null,
            array_fill_keys(HoldWriter::COLUMNS, null),
        );

        if (!$previous instanceof Aircraft) {
            return;
        }

        AircraftReleased::dispatch(
            $aircraft,
            (string) $previous->held_by_type,
            (string) $previous->held_by_id,
            $previous->held_for_user_id,
            AircraftReleaseReason::Overridden,
        );
    }
}
