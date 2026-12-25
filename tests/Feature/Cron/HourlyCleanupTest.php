<?php

declare(strict_types=1);

use App\Cron\Hourly\ClearExpiredInvites;
use App\Cron\Hourly\DeletePireps;
use App\Enums\PirepState;
use App\Events\CronHourly;
use App\Models\Invite;
use App\Models\Pirep;

it('removes only used up and expired invites', function (): void {
    $invite = fn (array $attrs): Invite => Invite::create(['token' => uniqid(), 'usage_count' => 0, ...$attrs]);
    $open = $invite([]);
    $unlimited = $invite(['usage_limit' => 0, 'usage_count' => 3, 'expires_at' => now()->addDay()]);
    $invite(['expires_at' => now()->subDay()]);
    $invite(['usage_limit' => 1, 'usage_count' => 1]);

    app(ClearExpiredInvites::class)->handle(new CronHourly());

    expect(Invite::pluck('id')->sort()->values()->all())->toBe([$open->id, $unlimited->id]);
});

it('keeps old PIREPs when the delete time is 0', function (): void {
    updateSetting('pireps.delete_rejected_hours', 0);
    $pirep = Pirep::factory()->create(['state' => PirepState::REJECTED, 'created_at' => now()->subYear()]);

    app(DeletePireps::class)->handle(new CronHourly());

    expect($pirep->fresh())->not->toBeNull();
});
