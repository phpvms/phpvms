<?php

declare(strict_types=1);

use App\Events\CronFifteenMinute;
use App\Events\NewsAdded;
use App\Models\News;
use App\Services\NewsService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;

/** A news item that still has to be announced. */
function pendingNews(?Carbon $at): News
{
    $news = News::factory()->create(['published_at' => $at]);
    $news->forceFill(['notify_on_publish' => true])->save();

    return $news;
}

beforeEach(function (): void {
    $this->travelTo(Carbon::parse('2027-01-04 10:00:00'));
});

it('announces a due item once', function (): void {
    Event::fake([NewsAdded::class]);
    $news = pendingNews(now()->addMinutes(15));

    event(new CronFifteenMinute());
    Event::assertNotDispatched(NewsAdded::class);

    $this->travel(15)->minutes();
    event(new CronFifteenMinute());
    event(new CronFifteenMinute());

    Event::assertDispatchedTimes(NewsAdded::class, 1);
    expect($news->fresh()->notify_on_publish)->toBeFalse();
});

it('ignores drafts and news without a stored announcement', function (): void {
    Event::fake([NewsAdded::class]);
    $draft = pendingNews(null);
    News::factory()->create();

    expect(app(NewsService::class)->announceDue())->toBe(0)
        ->and($draft->fresh()->notify_on_publish)->toBeTrue();
    Event::assertNotDispatched(NewsAdded::class);
});

it('follows a changed schedule', function (): void {
    Event::fake([NewsAdded::class]);
    $news = pendingNews(now()->addMinutes(15));
    $news->update(['published_at' => now()->addDay()]);

    $this->travel(15)->minutes();
    expect(app(NewsService::class)->announceDue())->toBe(0);

    $this->travel(1)->days();
    expect(app(NewsService::class)->announceDue())->toBe(1);
});

it('does not announce a scheduled item moved back to draft', function (): void {
    Event::fake([NewsAdded::class]);
    $news = pendingNews(now()->addMinutes(15));
    app(NewsService::class)->updateNews(['id' => $news->id, 'published_at' => null]);

    $this->travel(15)->minutes();

    expect(app(NewsService::class)->announceDue())->toBe(0);
});

it('keeps announcing when one item fails', function (): void {
    $bad = pendingNews(now()->subMinutes(2));
    $good = pendingNews(now()->subMinute());
    $seen = [];

    Event::forget(NewsAdded::class);
    Event::listen(NewsAdded::class, function (NewsAdded $event) use ($bad, &$seen): void {
        throw_if($event->news->is($bad), RuntimeException::class, 'failed');
        $seen[] = $event->news->id;
    });

    expect(app(NewsService::class)->announceDue())->toBe(1)
        ->and($seen)->toBe([$good->id]);
});
