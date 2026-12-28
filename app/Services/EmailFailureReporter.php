<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Role;
use App\Models\User;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Log;
use Throwable;

class EmailFailureReporter
{
    public function report(Throwable $exception, ?string $recipient = null): void
    {
        $message = $recipient === null
            ? 'Email delivery failed: '.$exception->getMessage()
            : 'Email to '.$recipient.' failed: '.$exception->getMessage();

        Log::emergency($message, ['exception' => $exception]);

        $admins = User::whereHas('roles', function (Builder $query): void {
            $query->where('name', Role::superAdminName());
        })->get();

        if ($admins->isEmpty()) {
            return;
        }

        Notification::make()
            ->title(__('notifications.email_failure.title'))
            ->body($recipient === null
                ? __('notifications.email_failure.body', ['error' => $exception->getMessage()])
                : __('notifications.email_failure.body_recipient', ['recipient' => $recipient, 'error' => $exception->getMessage()]))
            ->danger()
            ->sendToDatabase($admins);
    }
}
