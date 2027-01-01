<?php

declare(strict_types=1);

use App\Enums\NewsStatus;
use App\Events\NewsAdded;
use App\Events\NewsUpdated;
use App\Models\News;
use App\Models\User;
use App\Notifications\Messages;
use App\Notifications\Notifiables\PublicBroadcast;
use App\Services\NewsService;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;

/**
 * @param  array<string, mixed> $extra
 * @return array<string, mixed>
 */
function newsAttrs(array $extra = []): array
{
    return [
        'user_id' => User::factory()->create(['opt_in' => true])->id,
        'subject' => 'Winter schedule',
        'body'    => '<p>Body</p>',
        ...$extra,
    ];
}

it('reports the status from the publish date', function (): void {
    expect(News::factory()->draft()->create()->status())->toBe(NewsStatus::Draft)
        ->and(News::factory()->scheduled()->create()->status())->toBe(NewsStatus::Scheduled)
        ->and(News::factory()->create()->status())->toBe(NewsStatus::Published);
});

it('stores the announcement for scheduled news and drafts', function (?string $at): void {
    Event::fake([NewsAdded::class, NewsUpdated::class]);

    $news = app(NewsService::class)->addNews(newsAttrs(['published_at' => $at, 'send_notifications' => true]));

    expect($news->fresh()->notify_on_publish)->toBeTrue();
    Event::assertNotDispatched(NewsAdded::class);
})->with(['draft' => [null], 'scheduled' => ['2037-01-01 12:15:00']]);

it('announces live news at once', function (): void {
    Event::fake([NewsAdded::class, NewsUpdated::class]);

    $news = app(NewsService::class)->addNews(newsAttrs(['send_notifications' => true]));

    expect($news->fresh()->notify_on_publish)->toBeFalse();
    Event::assertDispatchedTimes(NewsAdded::class, 1);
});

it('announces a scheduled item once when it is published now', function (): void {
    Event::fake([NewsAdded::class, NewsUpdated::class]);
    $news = News::factory()->scheduled()->create();
    $news->forceFill(['notify_on_publish' => true])->save();

    app(NewsService::class)->updateNews(['id' => $news->id, 'published_at' => now(), 'send_notifications' => true]);

    expect($news->fresh()->notify_on_publish)->toBeFalse();
    Event::assertDispatchedTimes(NewsAdded::class, 1);
    Event::assertNotDispatched(NewsUpdated::class);
});

it('drops the stored announcement when it is switched off', function (): void {
    $news = News::factory()->scheduled()->create();
    $news->forceFill(['notify_on_publish' => true])->save();

    app(NewsService::class)->updateNews(['id' => $news->id, 'send_notifications' => false]);

    expect($news->fresh()->notify_on_publish)->toBeFalse();
});

it('keeps the stored announcement when the caller does not mention it', function (): void {
    $news = News::factory()->scheduled()->create();
    $news->forceFill(['notify_on_publish' => true])->save();

    app(NewsService::class)->updateNews(['id' => $news->id, 'subject' => 'Renamed']);

    expect($news->fresh()->notify_on_publish)->toBeTrue();
});

it('sends an update for news that was already live', function (): void {
    Event::fake([NewsAdded::class, NewsUpdated::class]);
    $news = News::factory()->create();

    app(NewsService::class)->updateNews(['id' => $news->id, 'send_notifications' => true]);

    Event::assertDispatchedTimes(NewsUpdated::class, 1);
    Event::assertNotDispatched(NewsAdded::class);
});

it('posts only public news to Discord and emails both', function (bool $public, string $event): void {
    Notification::fake();
    $reader = User::factory()->create(['opt_in' => true]);
    $news = News::factory()->create(['public' => $public]);

    event(new $event($news));

    Notification::assertSentTo($reader, Messages\NewsAdded::class);

    if ($public) {
        Notification::assertSentTo(app(PublicBroadcast::class), Messages\Broadcast\NewsAdded::class);
    } else {
        Notification::assertNotSentTo(app(PublicBroadcast::class), Messages\Broadcast\NewsAdded::class);
    }
})->with([
    'public'  => true,
    'private' => false,
])->with([NewsAdded::class, NewsUpdated::class]);

it('does not announce again when cron announces during the save', function (): void {
    Event::fake([NewsAdded::class, NewsUpdated::class]);
    $news = News::factory()->create();
    $news->forceFill(['notify_on_publish' => true])->save();

    // Cron claims the item right after the service has loaded it.
    News::retrieved(function (News $loaded): void {
        News::query()->whereKey($loaded->id)->update(['notify_on_publish' => false]);
    });

    app(NewsService::class)->updateNews(['id' => $news->id, 'send_notifications' => true]);

    Event::assertNotDispatched(NewsAdded::class);
    Event::assertNotDispatched(NewsUpdated::class);
});
