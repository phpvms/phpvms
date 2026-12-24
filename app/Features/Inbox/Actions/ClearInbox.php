<?php

declare(strict_types=1);

namespace App\Features\Inbox\Actions;

use App\Features\Inbox\Inbox;
use App\Models\User;

final class ClearInbox
{
    public function handle(User $user): void
    {
        Inbox::query($user)->delete();
    }
}
