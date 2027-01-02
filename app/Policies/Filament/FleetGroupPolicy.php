<?php

declare(strict_types=1);

namespace App\Policies\Filament;

use App\Policies\BasePolicy;

class FleetGroupPolicy extends BasePolicy
{
    protected string $subject = 'fleet-group';
}
