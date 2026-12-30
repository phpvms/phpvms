<?php

declare(strict_types=1);

namespace App\Features\Email\Actions;

use App\Contracts\Notification as BaseNotification;
use App\Models\Role;
use App\Models\User;
use App\Services\EmailFailureReporter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Notification;
use Throwable;

/**
 * Send a notification to all of the admins
 */
final readonly class NotifyAdmins
{
    public function __construct(private EmailFailureReporter $emailFailureReporter) {}

    public function handle(BaseNotification $notification): void
    {
        $admin_users = User::whereHas('roles', function (Builder $query): void {
            $query->where('name', Role::superAdminName());
        })->get();

        foreach ($admin_users as $user) {
            if (empty($user->email)) {
                continue;
            }

            try {
                Notification::send([$user], $notification);
            } catch (Throwable $exception) {
                $this->emailFailureReporter->report($exception, $user->email);
            }
        }
    }
}
