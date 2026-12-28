<?php

declare(strict_types=1);

namespace App\Notifications\Notifiables;

use App\Models\Role;
use App\Models\User;
use App\Notifications\Messages\BackupProblem;
use App\Support\AdminNotice;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use Illuminate\Support\Str;
use Spatie\Backup\Notifications\Notifiable;
use Spatie\Backup\Notifications\Notifications\BackupHasFailedNotification;
use Spatie\Backup\Notifications\Notifications\CleanupHasFailedNotification;
use Spatie\Backup\Notifications\Notifications\UnhealthyBackupWasFoundNotification;

/**
 * Where laravel-backup sends its notifications. Problems also go to the super admins,
 * whatever BACKUP_* says.
 *
 * Nothing here may throw: it runs while a backup error is being handled.
 */
class Backups extends Notifiable
{
    public function notify(mixed $instance): void
    {
        $problem = match (true) {
            $instance instanceof BackupHasFailedNotification => [
                'Backup failed',
                'The backup did not finish: '.$instance->event->exception->getMessage(),
            ],
            $instance instanceof UnhealthyBackupWasFoundNotification => [
                'Backup is unhealthy',
                'The backups on disk "'.$instance->event->diskName.'" need attention: '.$instance->event->failureMessages->pluck('message')->implode(' '),
            ],
            $instance instanceof CleanupHasFailedNotification => [
                'Backup cleanup failed',
                'Old backups could not be removed: '.$instance->event->exception->getMessage(),
            ],
            default => null,
        };

        if ($problem !== null) {
            $this->tellAdmins($problem[0], Str::limit($problem[1], 1000));
        }

        // The channels and addresses the site configured for laravel-backup
        rescue(fn () => parent::notify($instance));
    }

    private function tellAdmins(string $title, string $reason): void
    {
        rescue(fn (): bool => AdminNotice::send($title, e($reason)));

        $admins = rescue(fn () => User::whereHas('roles', fn (Builder $query) => $query->where('name', Role::superAdminName()))->get(), collect());

        // One at a time, so one bad address does not stop the rest
        foreach ($admins as $admin) {
            rescue(fn () => NotificationFacade::send([$admin], new BackupProblem($title, $reason)));
        }
    }
}
