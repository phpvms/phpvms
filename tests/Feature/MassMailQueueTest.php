<?php

declare(strict_types=1);

use App\Listeners\NotificationsSubscriber;
use App\Models\User;
use App\Notifications\Messages\NewsAdded;
use App\Services\CronService;
use App\Services\NewsService;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

it('leaves news mail to the cron on a site without a queue', function (bool $cron): void {
    config(['queue.default' => 'sync', 'mail.default' => 'array']);
    updateSetting('notifications.mail_news', true);
    User::factory()->create(['opt_in' => true]);
    Event::fake([NotificationSent::class]);

    if ($cron) {
        app(CronService::class)->updateLastRunTime();
    }

    app(NewsService::class)->addNews(['user_id' => User::query()->value('id'), 'subject' => 'S', 'body' => 'B', 'send_notifications' => true]);

    $queued = fn (): int => DB::table('jobs')->where('queue', NotificationsSubscriber::MASS_MAIL_QUEUE)->count();
    $sent = fn () => Event::dispatched(NotificationSent::class, fn ($e): bool => $e->notification instanceof NewsAdded);

    if (!$cron) {
        expect($queued())->toBe(0)->and($sent())->not->toBeEmpty();

        return;
    }

    expect($queued())->toBeGreaterThan(0)->and($sent())->toBeEmpty();

    collect(app(Schedule::class)->events())->firstWhere('description', 'mass-mail')->run(app());

    expect($queued())->toBe(0)->and($sent())->not->toBeEmpty();
})->with(['cron runs' => true, 'no cron' => false]);
