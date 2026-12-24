<?php

declare(strict_types=1);

namespace App\Features\Inbox\Actions;

use App\Features\Inbox\Inbox;
use App\Models\User;

final class MarkAllRead
{
    public function handle(User $user): void
    {
        Inbox::query($user)->whereNull('read_at')->update(['read_at' => now()]);
    }
}
