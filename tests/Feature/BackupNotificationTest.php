<?php

declare(strict_types=1);

use App\Models\Role;
use App\Models\User;
use App\Notifications\Messages\BackupProblem;
use App\Notifications\Notifiables\Backups;
use Filament\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Notification;
use Spatie\Backup\Events\CleanupHasFailed;
use Spatie\Backup\Events\UnhealthyBackupWasFound;
use Spatie\Backup\Notifications\EventHandler;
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
    // With no BACKUP_* set, laravel-backup's own channels stay empty
    Notification::assertNothingSentTo(app(Backups::class));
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

test('the other backup problems reach the admins', function (object $event): void {
    Notification::fake();

    event($event);

    Notification::assertSentTo($this->admin, BackupProblem::class);
    Notification::assertSentTo($this->admin, DatabaseNotification::class);
})->with([
    'unhealthy'      => fn (): UnhealthyBackupWasFound => new UnhealthyBackupWasFound('local', 'phpvms', collect([['check' => 'MaximumAgeInDays', 'message' => 'too old']])),
    'cleanup failed' => fn (): CleanupHasFailed => new CleanupHasFailed(new Exception('disk gone'), 'local', 'phpvms'),
]);

test('--disable-notifications silences the admins too', function (): void {
    Notification::fake();

    try {
        expect(Artisan::call('backup:run', ['--only-db' => true, '--config' => 'backup', '--disable-notifications' => true]))->toBe(1);
    } finally {
        // It is a static switch, so later tests would stay silent
        EventHandler::enable();
    }

    Notification::assertNothingSent();
});
