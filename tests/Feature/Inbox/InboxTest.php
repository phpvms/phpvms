<?php

declare(strict_types=1);

use App\Features\Comments\Actions\HideComment;
use App\Features\Comments\Actions\PostComment;
use App\Features\Comments\Actions\ReportComment;
use App\Features\Inbox\Actions\PruneInbox;
use App\Features\Inbox\Inbox;
use App\Features\Inbox\Livewire\InboxBadge;
use App\Features\Inbox\Livewire\InboxPage;
use App\Models\NavigationItem;
use App\Models\Pirep;
use App\Models\User;
use Database\Seeders\RolesPermissionsSeeder;
use Filament\Notifications\Notification as FilamentNotification;
use Igaster\LaravelTheme\Facades\Theme;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

/** @return array{User, User, Pirep} the PIREP owner, another pilot, the PIREP */
function inboxFlight(): array
{
    [$owner, $other] = User::factory()->count(2)->create();

    return [$owner, $other, Pirep::factory()->create(['user_id' => $owner->id])];
}

it('notifies the owner and the replied-to author once each, never the writer', function (): void {
    [$owner, $other, $pirep] = inboxFlight();
    $post = app(PostComment::class);

    $post->handle($owner, $pirep, 'My own flight');

    expect(Inbox::query()->count())->toBe(0);

    $top = $post->handle($other, $pirep, 'Nice');
    $post->handle($owner, $pirep, 'Thanks', $top);
    expect(Inbox::query($owner)->count())->toBe(1)
        ->and(Inbox::query($other)->sole()->data['is_reply'])->toBeTrue();

    // The owner is also the parent author: one notification, not two
    $mine = $post->handle($owner, $pirep, 'Top');
    Inbox::query()->delete();
    $post->handle($other, $pirep, 'Reply', $mine);
    expect(Inbox::query()->count())->toBe(1);
});

it('opens, marks and clears only your own items, and never leaves the site', function (): void {
    [$owner, $other, $pirep] = inboxFlight();
    $comment = app(PostComment::class)->handle($other, $pirep, 'Nice');
    $id = Inbox::query($owner)->sole()->id;

    $this->actingAs($other)->get(route('frontend.inbox.open', $id))->assertNotFound();
    Livewire::test(InboxPage::class)->call('markRead', $id)->assertNotFound();
    Livewire::test(InboxPage::class)->call('markAllRead')->call('clear');
    expect(Inbox::query($owner)->sole()->read_at)->toBeNull();

    $this->actingAs($owner)->get(route('frontend.inbox.open', $id))
        ->assertRedirect(url('pireps/'.$pirep->id).'#comment-'.$comment->id);
    expect(Inbox::query($owner)->sole()->read_at)->not->toBeNull();

    Inbox::query($owner)->update(['data' => ['pirep_id' => $pirep->id, 'url' => '//evil.example']]);
    $this->get(route('frontend.inbox.open', $id))->assertRedirect(route('frontend.inbox.index'));

    $pirep->delete();
    $this->get(route('frontend.inbox.open', $id))->assertRedirect(route('frontend.inbox.index'));
});

it('lists reports and comments, hiding the text of hidden and deleted ones', function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    [$owner, $other, $pirep] = inboxFlight();
    $admin = createAdminUser();
    $comment = app(PostComment::class)->handle($other, $pirep, 'Secret <b>words</b>');
    app(ReportComment::class)->handle($owner, $comment, 'rude');

    $this->actingAs($owner)->get(route('frontend.inbox.index'))->assertOk()
        ->assertSee('Secret &lt;b&gt;words&lt;/b&gt;', false)->assertDontSee('<b>words</b>', false);

    app(HideComment::class)->handle($admin, $comment);
    Livewire::test(InboxPage::class)->assertDontSee('Secret')->assertSee('no longer available');

    $this->actingAs($admin);
    Livewire::test(InboxPage::class)->assertSee('was reported')->assertSee('Secret')->assertSee('rude');

    $comment->delete();
    Livewire::test(InboxPage::class)->assertDontSee('Secret');
});

it('marks, clears and prunes only inbox rows, leaving the admin bell and addon rows', function (): void {
    [$owner, $other, $pirep] = inboxFlight();
    $post = app(PostComment::class);
    FilamentNotification::make()->title('Panel')->sendToDatabase($owner);
    $owner->notifications()->create(['id' => fake()->uuid(), 'type' => 'Addon\\Notice', 'data' => []]);
    $this->actingAs($owner);
    $post->handle($other, $pirep, 'Old');
    $old = Inbox::query($owner)->sole()->id;

    // The menu draws the entry several times, with one count query
    DB::enableQueryLog();
    Blade::render('<x-vms::shell.inbox /><x-vms::shell.inbox />');
    expect(DB::getQueryLog())->toHaveCount(1);
    DB::disableQueryLog();

    Livewire::test(InboxPage::class)->call('markAllRead')->assertDispatched('inbox-updated', unread: 0);
    expect($owner->unreadNotifications()->count())->toBe(2);

    // Every row is read and old, the bell and addon rows too
    $owner->notifications()->update(['read_at' => now()->subDays(31)]);
    $post->handle($other, $pirep, 'New');
    app(PruneInbox::class)->handle();
    expect(Inbox::query($owner)->whereKey($old)->exists())->toBeFalse()
        ->and(Inbox::query($owner)->count())->toBe(1)
        ->and($owner->notifications()->count())->toBe(3);

    Inbox::query($owner)->update(['read_at' => now()->subDays(29)]);
    $post->handle($other, $pirep, 'Unread');
    app(PruneInbox::class)->handle();
    expect(Inbox::query($owner)->count())->toBe(2);

    Livewire::test(InboxPage::class)->call('clear');
    expect(Inbox::query($owner)->count())->toBe(0)
        ->and($owner->notifications()->count())->toBe(2);
});

it('raises the menu badge on the next poll after a new comment', function (): void {
    [$owner, $other, $pirep] = inboxFlight();

    // Once per page, for signed-in pilots only
    $this->get(route('frontend.livemap.index'))->assertDontSeeHtml('wire:poll.30s="check"');
    $page = $this->actingAs($owner)->get(route('frontend.pireps.show', $pirep->id));
    expect(substr_count($page->getContent(), 'wire:poll.30s="check"'))->toBe(1);

    $badge = Livewire::test(InboxBadge::class)->call('check')->assertDispatched('inbox-updated', unread: 0);
    app(PostComment::class)->handle($other, $pirep, 'Nice');
    $badge->call('check')->assertDispatched('inbox-updated', unread: 1);
});

it('has no inbox page on a theme that does not draw it', function (): void {
    updateSetting('general.theme', 'seven');
    Theme::set('seven');

    $this->actingAs(User::factory()->create())->get(route('frontend.inbox.index'))->assertNotFound();
});

it('puts Inbox after Dashboard in the menu, or first without one', function (): void {
    $this->actingAs(User::factory()->create());
    $inbox = 'href="'.route('frontend.inbox.index').'"';
    $dashboard = 'href="'.route('frontend.dashboard.index').'"';
    $flights = 'href="'.route('frontend.flights.index').'"';

    NavigationItem::factory()->forRoute('frontend.flights.index')->create(['sort' => 2]);
    $home = NavigationItem::factory()->forRoute('frontend.dashboard.index')->create(['sort' => 1]);

    $this->get(route('frontend.inbox.index'))->assertSeeInOrder([$dashboard, $inbox, $flights], false);

    $home->delete();
    app()->forgetScopedInstances();
    $this->get(route('frontend.inbox.index'))->assertSeeInOrder([$inbox, $flights], false);
});

it('keeps read notifications when the prune setting is below 1', function (int $days): void {
    [$owner, $other, $pirep] = inboxFlight();
    app(PostComment::class)->handle($other, $pirep, 'Nice');
    $owner->notifications()->update(['read_at' => now()->subYear()]);
    updateSetting('activity_feed.inbox_prune_days', $days);

    app(PruneInbox::class)->handle();

    expect(Inbox::query($owner)->count())->toBe(1);
})->with([0, -30]);
