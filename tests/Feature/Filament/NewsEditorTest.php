<?php

declare(strict_types=1);

use App\Enums\NewsStatus;
use App\Events\NewsAdded;
use App\Events\NewsUpdated;
use App\Filament\Resources\News\NewsResource;
use App\Filament\Resources\News\Pages\CreateNews;
use App\Filament\Resources\News\Pages\EditNews;
use App\Filament\Resources\News\Pages\ListNews;
use App\Models\News;
use App\Models\User;
use App\Services\NewsService;
use Database\Seeders\RolesPermissionsSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->travelTo(Carbon::parse('2027-01-04 10:07:00'));
    $this->seed(RolesPermissionsSeeder::class);
    $this->admin = createAdminUser();
    $this->actingAs($this->admin);
    Event::fake([NewsAdded::class, NewsUpdated::class]);
});

/** @param array<string, mixed> $data */
function createNewsWith(array $data): mixed
{
    return Livewire::test(CreateNews::class)
        ->fillForm(['subject' => 'Winter schedule', 'body' => '<p>Body</p>', ...$data])
        ->call('create');
}

function editNews(News $news): mixed
{
    return Livewire::test(EditNews::class, ['record' => $news->getRouteKey()]);
}

it('saves a draft by default', function (): void {
    createNewsWith([])->assertHasNoFormErrors();

    expect(News::sole()->published_at)->toBeNull();
});

it('records the author', function (): void {
    createNewsWith([])->assertHasNoFormErrors();

    expect(News::sole()->user_id)->toBe($this->admin->id);
});

it('publishes now at the exact time', function (): void {
    createNewsWith(['status' => 'published', 'send_notifications' => true])->assertHasNoFormErrors();

    expect(News::sole()->published_at->toDateTimeString())->toBe('2027-01-04 10:07:00');
    Event::assertDispatchedTimes(NewsAdded::class, 1);
});

it('schedules on a quarter hour', function (): void {
    createNewsWith([
        'status'             => 'scheduled',
        'publish_date'       => '2027-01-08',
        'publish_time'       => '18:15',
        'send_notifications' => true,
    ])->assertHasNoFormErrors();

    $news = News::sole();

    expect($news->published_at->toDateTimeString())->toBe('2027-01-08 18:15:00')
        ->and($news->notify_on_publish)->toBeTrue();
    Event::assertNotDispatched(NewsAdded::class);
});

it('rejects times that are off the quarter hour or past', function (string $date, string $time): void {
    createNewsWith(['status' => 'scheduled', 'publish_date' => $date, 'publish_time' => $time])
        ->assertHasFormErrors(['publish_time']);

    expect(News::count())->toBe(0);
})->with([
    'off the quarter hour' => ['2027-01-08', '18:07'],
    'past'                 => ['2027-01-04', '10:00'],
]);

it('needs a date and a time to schedule', function (): void {
    createNewsWith(['status' => 'scheduled', 'publish_date' => null, 'publish_time' => null])
        ->assertHasFormErrors(['publish_date', 'publish_time']);
});

it('keeps the date of live news', function (): void {
    $news = News::factory()->create(['published_at' => '2027-01-01 09:03:00']);

    editNews($news)->fillForm(['subject' => 'Renamed'])->call('save')->assertHasNoFormErrors();

    expect($news->refresh()->subject)->toBe('Renamed')
        ->and($news->published_at->toDateTimeString())->toBe('2027-01-01 09:03:00');
    Event::assertNotDispatched(NewsUpdated::class);
});

it('keeps an older schedule that is off the quarter hour', function (): void {
    $news = News::factory()->create(['published_at' => '2027-01-08 18:07:00']);

    editNews($news)->fillForm(['subject' => 'Renamed'])->call('save')->assertHasNoFormErrors();

    expect($news->refresh()->subject)->toBe('Renamed')
        ->and($news->published_at->toDateTimeString())->toBe('2027-01-08 18:07:00');
});

it('moves a scheduled item back to draft', function (): void {
    $news = News::factory()->scheduled()->create();

    editNews($news)->fillForm(['status' => 'draft'])->call('save')->assertHasNoFormErrors();

    expect($news->refresh()->published_at)->toBeNull();
});

it('shows the stored announcement', function (): void {
    $news = News::factory()->create(['published_at' => '2027-01-08 18:15:00']);
    $news->forceFill(['notify_on_publish' => true])->save();

    editNews($news)->assertFormSet([
        'status'             => 'scheduled',
        'publish_date'       => '2027-01-08',
        'publish_time'       => '18:15',
        'send_notifications' => true,
    ]);
});

it('does not announce twice from a stale page', function (): void {
    $news = News::factory()->create(['published_at' => '2027-01-04 10:15:00']);
    $news->forceFill(['notify_on_publish' => true])->save();
    $page = editNews($news);

    $this->travelTo(Carbon::parse('2027-01-04 10:16:00'));
    app(NewsService::class)->announceDue();
    $page->fillForm(['subject' => 'Renamed'])->call('save')->assertHasNoFormErrors();

    expect($news->refresh()->subject)->toBe('Renamed')
        ->and($news->published_at->toDateTimeString())->toBe('2027-01-04 10:15:00');
    Event::assertDispatchedTimes(NewsAdded::class, 1);
    Event::assertNotDispatched(NewsUpdated::class);
});

it('switches notifications off again after an update was sent', function (): void {
    $news = News::factory()->create();

    editNews($news)
        ->fillForm(['send_notifications' => true])
        ->call('save')
        ->assertFormSet(['send_notifications' => false])
        ->call('save');

    Event::assertDispatchedTimes(NewsUpdated::class, 1);
});

it('requires news permissions', function (): void {
    $news = News::factory()->create();
    $this->actingAs(User::factory()->create());

    $this->get(NewsResource::getUrl('create', panel: 'admin'))->assertForbidden();
    $this->get(NewsResource::getUrl('edit', ['record' => $news], panel: 'admin'))->assertForbidden();
});

it('filters the list by status', function (NewsStatus $status): void {
    $items = [
        'draft'     => News::factory()->draft()->create(),
        'scheduled' => News::factory()->scheduled()->create(),
        'published' => News::factory()->create(),
    ];

    Livewire::test(ListNews::class)
        ->filterTable('status', $status->value)
        ->assertCanSeeTableRecords([$items[$status->value]])
        ->assertCanNotSeeTableRecords(collect($items)->except($status->value)->values()->all());
})->with(NewsStatus::cases());

it('rejects an off-step time on another day', function (string $publishedAt, string $newDate): void {
    $news = News::factory()->create(['published_at' => $publishedAt]);

    editNews($news)
        ->fillForm(['status' => 'scheduled', 'publish_date' => $newDate, 'publish_time' => Carbon::parse($publishedAt)->format('H:i')])
        ->call('save')
        ->assertHasFormErrors(['publish_time']);

    expect($news->refresh()->published_at->toDateTimeString())->toBe($publishedAt);
})->with([
    'older schedule moved'  => ['2027-01-08 18:07:00', '2027-01-09'],
    'live item rescheduled' => ['2027-01-03 10:07:00', '2027-01-09'],
]);

it('keeps the notification choice when a stale page reschedules the item', function (): void {
    $news = News::factory()->create(['published_at' => '2027-01-04 10:15:00']);
    $news->forceFill(['notify_on_publish' => true])->save();
    $page = editNews($news);

    $this->travelTo(Carbon::parse('2027-01-04 10:16:00'));
    app(NewsService::class)->announceDue();
    $page->fillForm(['publish_date' => '2027-01-08', 'publish_time' => '18:15'])->call('save')->assertHasNoFormErrors();

    expect($news->refresh()->published_at->toDateTimeString())->toBe('2027-01-08 18:15:00')
        ->and($news->notify_on_publish)->toBeTrue();
    Event::assertDispatchedTimes(NewsAdded::class, 1);
});
