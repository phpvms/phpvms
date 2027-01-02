<?php

declare(strict_types=1);

namespace App\Features\Fleet\Enums;

enum FleetAssignMode
{
    case Add;
    case Remove;
    case Replace;
}
