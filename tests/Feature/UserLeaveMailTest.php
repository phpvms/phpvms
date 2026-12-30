<?php

declare(strict_types=1);

use App\Cron\Nightly\PilotLeave;
use App\Enums\UserState;
use App\Events\CronNightly;
use App\Events\UserStateChanged;
use App\Features\PilotLeave\Notifications\AdminUserLeave;
use App\Models\Pirep;
use App\Models\User;
use App\Services\PirepService;
use Carbon\Carbon;
use Database\Seeders\RolesPermissionsSeeder;
use Illuminate\Support\Facades\Notification;

use function Pest\Laravel\seed;

beforeEach(function (): void {
    seed(RolesPermissionsSeeder::class);
});

test('the nightly leave check mails the admins and not the pilot', function (): void {
    Notification::fake();
    updateSetting('pilots.auto_leave_days', 1);

    $admin = createAdminUser();
    $pilot = User::factory()->create([
        'state'        => UserState::ACTIVE,
        'created_at'   => Carbon::parse('2020-01-01'),
        'lastlogin_at' => Carbon::parse('2020-03-15 12:00'),
    ]);
    Pirep::factory()->create([
        'user_id'      => $pilot->id,
        'created_at'   => Carbon::parse('2020-02-10 12:00'),
        'submitted_at' => Carbon::parse('2020-02-10 12:00'),
    ]);

    app(PilotLeave::class)->handle(new CronNightly());

    Notification::assertNotSentTo($pilot, AdminUserLeave::class);
    Notification::assertSentTo($admin, AdminUserLeave::class, function (AdminUserLeave $mail) use ($admin): bool {
        expect((string) $mail->toMail($admin)->render())->toContain('Feb 10, 2020', 'Mar 15, 2020');

        return true;
    });
});

test('a PIREP from a pilot on leave mails the admins that they are back', function (): void {
    Notification::fake();

    $admin = createAdminUser();
    $pilot = User::factory()->create(['state' => UserState::ON_LEAVE]);
    $pirep = Pirep::factory()->create([
        'user_id'    => $pilot->id,
        'created_at' => Carbon::parse('2020-04-20 12:00'),
    ]);

    app(PirepService::class)->submit($pirep);

    Notification::assertNotSentTo($pilot, AdminUserLeave::class);
    Notification::assertSentTo($admin, AdminUserLeave::class, function (AdminUserLeave $mail) use ($admin): bool {
        expect((string) $mail->toMail($admin)->render())->toContain('A pilot is back from leave', 'Apr 20, 2020');

        return $mail->returned;
    });
});

test('a change from on leave to another state sends no leave mail', function (): void {
    Notification::fake();

    $admin = createAdminUser();
    $pilot = User::factory()->create(['state' => UserState::SUSPENDED]);

    event(new UserStateChanged($pilot, UserState::ON_LEAVE));

    Notification::assertNotSentTo($admin, AdminUserLeave::class);
});
