<?php

declare(strict_types=1);

use App\Filament\Pages\Dashboard;
use App\Filament\Widgets\VersionWidget;
use App\Http\Middleware\AdminGate;
use Database\Seeders\RolesPermissionsSeeder;
use Filament\Facades\Filament;
use Filament\Livewire\DatabaseNotifications;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->withMiddleware([AdminGate::class]);
    $this->seed(RolesPermissionsSeeder::class);
    Filament::setCurrentPanel('admin');
    $this->actingAs(createAdminUser(['airline_id' => null]));
});

/**
 * The snapshot of one component on the dashboard, opened while setup was complete.
 *
 * @return array{snapshot: string, updates: array<mixed>, calls: array<mixed>}
 */
function dashboardComponent(string $html, string $class): array
{
    preg_match_all('/wire:snapshot="([^"]+)"/', $html, $matches);

    foreach ($matches[1] as $raw) {
        $snapshot = htmlspecialchars_decode($raw, ENT_QUOTES);

        if (app('livewire.factory')->resolveComponentClass(json_decode($snapshot, true)['memo']['name']) === $class) {
            return ['snapshot' => $snapshot, 'updates' => [], 'calls' => []];
        }
    }

    throw new RuntimeException($class.' is not on the dashboard');
}

it('gates a dashboard widget update once setup is reset', function (): void {
    $html = $this->get(Dashboard::getUrl(panel: 'admin'))->assertOk()->getContent();
    $widget = dashboardComponent($html, VersionWidget::class);

    updateSetting('general.setup_completed', false);
    Livewire::flushState();

    $this->postJson(Livewire::getUpdateUri(), ['components' => [$widget]], ['X-Livewire' => 'true'])
        ->assertRedirect(Dashboard::getUrl(panel: 'admin'));
});

it('lets the dashboard and its panel chrome update while setup is incomplete', function (): void {
    $html = $this->get(Dashboard::getUrl(panel: 'admin'))->assertOk()->getContent();
    $components = [dashboardComponent($html, Dashboard::class), dashboardComponent($html, DatabaseNotifications::class)];

    updateSetting('general.setup_completed', false);
    Livewire::flushState();

    $this->postJson(Livewire::getUpdateUri(), ['components' => $components], ['X-Livewire' => 'true'])->assertOk();
});
