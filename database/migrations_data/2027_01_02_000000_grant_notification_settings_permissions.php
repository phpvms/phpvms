<?php

declare(strict_types=1);

use App\Models\Permission;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\PermissionRegistrar;

/**
 * Data migration: the notification settings moved from the Settings page to
 * their own page. Grant its permissions to every role and user that holds the
 * matching Settings permission, so nobody loses access to them.
 *
 * Idempotent: givePermissionTo() skips a permission the holder already has.
 */
return new class() extends Migration
{
    public function up(): void
    {
        $guard = config('roles.guard', 'web');

        foreach (['view', 'edit'] as $ability) {
            $settings = Permission::where(['name' => $ability.':settings', 'guard_name' => $guard])->first();
            if ($settings === null) {
                continue;
            }

            $notifications = Permission::firstOrCreate(['name' => $ability.':notification-settings', 'guard_name' => $guard]);

            foreach ($settings->roles as $role) {
                $role->givePermissionTo($notifications);
            }

            foreach ($settings->users as $user) {
                $user->givePermissionTo($notifications);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
