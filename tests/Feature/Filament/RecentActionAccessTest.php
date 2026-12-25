<?php

declare(strict_types=1);

use App\Enums\UserState;
use App\Filament\Resources\Users\UserResource;
use App\Filament\Widgets\RecentActionWidget;
use App\Models\Permission;
use App\Models\User;
use Filament\Facades\Filament;

use function Pest\Livewire\livewire;

test('recent action lists pending pilots only for a viewer who can see users', function (array $permissions, bool $listed, bool $linked): void {
    Filament::setCurrentPanel('admin');
    $pending = User::factory()->create(['state' => UserState::PENDING]);
    $viewer = User::factory()->create();

    foreach ($permissions as $permission) {
        Permission::findOrCreate($permission, 'web');
    }

    $this->actingAs($viewer->givePermissionTo($permissions));

    $widget = livewire(RecentActionWidget::class);
    $listed ? $widget->assertSee($pending->email) : $widget->assertDontSee($pending->email);

    $url = UserResource::getUrl('edit', ['record' => $pending]);
    $linked ? $widget->assertSeeHtml($url) : $widget->assertDontSeeHtml($url);
})->with([
    'dashboard only' => [['view:dashboard'], false, false],
    'view:user'      => [['view:dashboard', 'view:user'], true, false],
    'edit:user'      => [['view:dashboard', 'view:user', 'edit:user'], true, true],
]);
