<?php

declare(strict_types=1);

use App\Models\User;
use Database\Seeders\RolesPermissionsSeeder;
use Filament\Facades\Filament;
use Filament\Livewire\DatabaseNotifications;
use Filament\Navigation\NavigationItem;
use Filament\Notifications\Notification;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesPermissionsSeeder::class);

    $this->admin = createAdminUser();
    $this->actingAs($this->admin);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

/** @return list<NavigationItem> the ungrouped entries at the head of the menu */
function headOfMenu(): array
{
    return collect(collect(Filament::getPanel('admin')->getNavigation())->first()->getItems())->values()->all();
}

it("badges the entry under Dashboard with this user's unread notifications only", function (): void {
    $notification = Notification::make()->title('Hello');
    $notification->sendToDatabase(User::factory()->create());

    expect(headOfMenu()[1]->getLabel())->toBe(__('filament.notifications_nav'))
        ->and(headOfMenu()[1]->getBadge())->toBeNull();

    $notification->sendToDatabase($this->admin);

    expect(headOfMenu()[1]->getBadge())->toBe('1');
});

it('refreshes the menu when the unread count changes', function (): void {
    Notification::make()->title('Hello')->sendToDatabase($this->admin);

    Livewire::test(DatabaseNotifications::class)
        ->call('$refresh')
        ->assertNotDispatched('refresh-sidebar')
        ->call('markAllNotificationsAsRead')
        ->assertDispatched('refresh-sidebar');
});
