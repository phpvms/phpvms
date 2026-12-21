<?php

declare(strict_types=1);

namespace App\Events;

use App\Contracts\Event;
use App\Models\UserAward;

/**
 * An admin removed an award from a pilot. Fired after the row is deleted, so
 * `$userAward` no longer exists in the database.
 */
class AwardRemoved extends Event
{
    public function __construct(public UserAward $userAward) {}
}
