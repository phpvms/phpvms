<?php

declare(strict_types=1);

namespace App\Features\Fleet\Enums;

/**
 * What a `fleet_assignments` row can belong to, by the column that names it.
 */
enum FleetOwner: string
{
    case Flight = 'flight_id';
    case Bundle = 'bundle_id';
    case Group = 'owner_group_id';
}
