<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Role;
use App\Models\User;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Builder;

/**
 * A warning that stays in the admin panel of every super admin until dismissed.
 */
final class AdminNotice
{
    /**
     * @return bool false when there is no super admin to tell yet
     */
    public static function send(string $title, string $body): bool
    {
        $admins = User::query()->whereHas('roles', fn (Builder $query) => $query->where('name', Role::superAdminName()))->get();

        if ($admins->isEmpty()) {
            return false;
        }

        Notification::make()->title($title)->body($body)->warning()->persistent()->sendToDatabase($admins);

        return true;
    }
}
