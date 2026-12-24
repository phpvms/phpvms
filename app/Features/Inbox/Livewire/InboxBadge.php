<?php

declare(strict_types=1);

namespace App\Features\Inbox\Livewire;

use App\Features\Inbox\Inbox;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Renderless;
use Livewire\Component;

/**
 * Keeps the menu badges current. It is drawn once, in the layout, because the
 * sidebar slot prints twice. Livewire slows the poll in a background tab.
 */
class InboxBadge extends Component
{
    #[Renderless]
    public function check(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if($user === null, 403);

        $this->dispatch('inbox-updated', unread: Inbox::unreadCount($user));
    }

    public function render(): string
    {
        return '<div class="hidden" wire:poll.30s="check"></div>';
    }
}
