<?php

declare(strict_types=1);

use App\Events\NewsAdded;
use App\Events\NewsUpdated;
use App\Filament\Resources\News\Pages\ListNews;
use App\Models\News;
use Database\Seeders\RolesPermissionsSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    $this->actingAs(createAdminUser());
});

it('publishes now without a date and saves a draft when Draft is on', function (): void {
    Livewire::test(ListNews::class)
        ->mountAction('create')
        ->fillForm(['subject' => 'Now Item', 'body' => '<p>Body.</p>'])
        ->callMountedAction(['another' => true])
        ->assertHasNoActionErrors()
        ->assertSchemaStateSet(['is_draft' => false])
        ->fillForm(['subject' => 'Draft Item', 'body' => '<p>Body.</p>', 'is_draft' => true])
        ->assertFormFieldHidden('published_at')
        ->assertFormFieldHidden('send_notifications')
        ->callMountedAction()
        ->assertHasNoActionErrors();

    expect(News::where('subject', 'Now Item')->firstOrFail()->published_at?->isFuture())->toBeFalse()
        ->and(News::where('subject', 'Draft Item')->firstOrFail()->published_at)->toBeNull();
});

it('opens a draft with Draft on and publishes it when switched off', function (): void {
    $news = News::factory()->draft()->create();

    Livewire::test(ListNews::class)
        ->mountAction(TestAction::make('edit')->table($news))
        ->assertSchemaStateSet(['is_draft' => true])
        ->fillForm(['is_draft' => false])
        ->callMountedAction()
        ->assertHasNoActionErrors();

    expect($news->refresh()->published_at)->not->toBeNull();
});

it('keeps the date of a scheduled item until it is made a draft', function (): void {
    $news = News::factory()->scheduled(now()->addWeek()->startOfMinute())->create();
    $date = $news->published_at;

    $edit = fn () => Livewire::test(ListNews::class)->mountAction(TestAction::make('edit')->table($news));

    $edit()->assertSchemaStateSet(['is_draft' => false])->callMountedAction()->assertHasNoActionErrors();

    expect($news->refresh()->published_at?->equalTo($date))->toBeTrue();

    $edit()->fillForm(['is_draft' => true])->callMountedAction()->assertHasNoActionErrors();

    expect($news->refresh()->published_at)->toBeNull();
});

it('sends notifications when switched on, but not for a future date', function (): void {
    Event::fake([NewsAdded::class, NewsUpdated::class]);
    $later = now()->addWeek()->format('Y-m-d H:i:s');
    $item = ['body' => '<p>Body.</p>', 'send_notifications' => true];

    Livewire::test(ListNews::class)
        ->callAction('create', [...$item, 'subject' => 'Later Item', 'published_at' => $later])
        ->assertHasNoActionErrors();

    Event::assertNotDispatched(NewsAdded::class);

    Livewire::test(ListNews::class)
        ->callAction('create', [...$item, 'subject' => 'Sent Item'])
        ->assertHasNoActionErrors();

    Event::assertDispatched(NewsAdded::class, fn (NewsAdded $event): bool => $event->news->subject === 'Sent Item');

    $news = News::where('subject', 'Sent Item')->firstOrFail();
    $edit = fn () => Livewire::test(ListNews::class)->mountAction(TestAction::make('edit')->table($news));

    // Switched on first, then moved to a future date.
    $edit()->fillForm(['send_notifications' => true])
        ->fillForm(['published_at' => $later])
        ->assertFormFieldHidden('send_notifications')
        ->callMountedAction()
        ->assertHasNoActionErrors();

    Event::assertNotDispatched(NewsUpdated::class);

    $edit()->fillForm(['published_at' => null, 'send_notifications' => true])
        ->callMountedAction()
        ->assertHasNoActionErrors();

    Event::assertDispatched(NewsUpdated::class);
});
