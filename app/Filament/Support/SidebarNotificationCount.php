<?php

declare(strict_types=1);

namespace App\Filament\Support;

use Filament\Livewire\DatabaseNotifications;
use Livewire\ComponentHook;
use Livewire\Mechanisms\HandleComponents\ComponentContext;

/**
 * The sidebar's "Notifications" badge is part of another Livewire component, so
 * it is refreshed when the unread count seen by the bell component changes.
 */
final class SidebarNotificationCount extends ComponentHook
{
    private ?int $count = null;

    /**
     * @param array<string, mixed> $memo
     */
    public function hydrate(array $memo): void
    {
        $this->count = $memo['unread'] ?? null;
    }

    public function render(): void
    {
        if (!$this->component instanceof DatabaseNotifications) {
            return;
        }

        $count = $this->component->getUnreadNotificationsCount();

        if ($this->count !== null && $count !== $this->count) {
            $this->component->dispatch('refresh-sidebar');
        }

        $this->count = $count;
    }

    public function dehydrate(ComponentContext $context): void
    {
        if ($this->component instanceof DatabaseNotifications) {
            $context->addMemo('unread', $this->count);
        }
    }
}
