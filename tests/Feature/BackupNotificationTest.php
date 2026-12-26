<?php

declare(strict_types=1);

use App\Models\Role;
use App\Models\User;
use App\Notifications\Messages\BackupProblem;
use Filament\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Notification;
use Spatie\Backup\Notifications\Notifications\BackupHasFailedNotification;

beforeEach(function (): void {
    $this->admin = User::factory()->create();
    $this->admin->assignRole(Role::firstOrCreate(['name' => Role::superAdminName(), 'guard_name' => 'web']));

    // A real backup:run that fails: there is no such connection to dump.
    // The tests pass --config, or the command keeps the config it was built with.
    config(['backup.backup.source.databases' => ['missing']]);
});

test('a failed backup reaches the admins and not a pilot', function (): void {
    Notification::fake();
    $pilot = User::factory()->create();

    expect(Artisan::call('backup:run', ['--only-db' => true, '--config' => 'backup']))->toBe(1);

    expect(Artisan::output())->toContain('db driver `missing`');
    Notification::assertSentTo($this->admin, BackupProblem::class);
    Notification::assertSentTo($this->admin, DatabaseNotification::class);
    Notification::assertNothingSentTo($pilot);
});

test('a notification that cannot be sent does not hide the backup error', function (): void {
    config([
        'backup.notifications.notifications' => [BackupHasFailedNotification::class => ['mail']],
        'mail.default'                       => 'smtp',
        'mail.mailers.smtp.host'             => '127.0.0.1',
        'mail.mailers.smtp.port'             => 1,
    ]);

    expect(Artisan::call('backup:run', ['--only-db' => true, '--config' => 'backup']))->toBe(1)
        ->and(Artisan::output())->toContain('db driver `missing`')
        ->and($this->admin->notifications()->count())->toBe(1);
});
