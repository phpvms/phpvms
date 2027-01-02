<?php

declare(strict_types=1);

namespace App\Features\Fleet\Enums;

/**
 * Which rule decided what a flight accepts.
 */
enum FleetSource
{
    case Flight;
    case Bundle;
    case Fallback;
}
