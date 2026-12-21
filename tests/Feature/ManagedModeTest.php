<?php

declare(strict_types=1);

use App\Filament\Backups\Backups;
use App\Providers\Filament\AdminPanelProvider;
use Filament\Panel;
use Illuminate\Console\Scheduling\Schedule as ScheduleInstance;
use Illuminate\Support\Facades\Schedule;

/**
 * Builds the admin panel and the schedule again with the current config, as both are read at boot.
 *
 * @return array{pages: array<int, string>, commands: array<int, string>}
 */
function managedModeSurface(): array
{
    $pages = new AdminPanelProvider(app())->panel(Panel::make())->getPages();

    Schedule::swap(new ScheduleInstance());
    require base_path('routes/console.php');

    $commands = collect(Schedule::events())
        ->map(fn ($event): string => (string) $event->command)
        ->filter(fn (string $command): bool => str_contains($command, 'backup:'))
        ->values()
        ->all();

    return ['pages' => $pages, 'commands' => $commands];
}

it('registers the Backups page and schedule when not managed', function (): void {
    config(['phpvms.managed' => false, 'backup.backup.enabled' => true]);

    $surface = managedModeSurface();

    expect($surface['pages'])->toContain(Backups::class)
        ->and($surface['commands'])->toHaveCount(3);
});

it('drops the Backups page and schedule when managed', function (): void {
    config(['phpvms.managed' => true, 'backup.backup.enabled' => true]);

    $surface = managedModeSurface();

    expect($surface['pages'])->not->toContain(Backups::class)
        ->and($surface['commands'])->toBeEmpty();

    // config/roles.php reads the env var directly, so load it again with the flag on.
    $_SERVER['PHPVMS_MANAGED'] = 'true';
    config(['roles' => require config_path('roles.php')]);
    unset($_SERVER['PHPVMS_MANAGED']);

    // Saving a role keeps only registry names, so the backup grants must be declared without the page.
    expect(array_keys(config('roles.custom_permissions.Backups', [])))
        ->toBe(['view:backups', 'create-backup', 'download-backup', 'delete-backup']);
});
