<?php

declare(strict_types=1);

namespace App\Events;

use App\Contracts\Event;
use App\Models\Pirep;

class PirepRejected extends Event
{
    /** @param bool $automatic decided by the filing rules, not by a person */
    public function __construct(public Pirep $pirep, public bool $automatic = false) {}
}
