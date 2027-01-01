<?php

declare(strict_types=1);

namespace App\Features\Bids\Concerns;

use App\Models\Bid;
use App\Models\User;

/**
 * For Livewire components that change the pilot's bids without a page load:
 * tells the page the new count, so the menu badge does not keep the old one.
 */
trait AnnouncesBidCount
{
    private function announceBidCount(User $user): void
    {
        $this->dispatch('bids-updated', count: Bid::query()->where('user_id', $user->id)->count());
    }
}
