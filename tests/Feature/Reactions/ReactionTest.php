<?php

declare(strict_types=1);

use App\Enums\UserState;
use App\Events\AwardRemoved;
use App\Features\ActivityFeed\Actions\ForgetEntries;
use App\Features\ActivityFeed\Models\FeedEntry;
use App\Features\ActivityFeed\Queries\Feed;
use App\Features\Comments\Actions\PostComment;
use App\Features\Inbox\Inbox;
use App\Features\Inbox\Livewire\InboxPage;
use App\Features\Reactions\Actions\ToggleReaction;
use App\Features\Reactions\Livewire\ReactionBar;
use App\Features\Reactions\Models\UserReaction;
use App\Features\Reactions\Queries\ReactionSummaries;
use App\Features\Reactions\Reactables;
use App\Models\Airline;
use App\Models\Award;
use App\Models\Pirep;
use App\Models\User;
use App\Models\UserAward;
use App\Services\PirepService;
use App\Settings\ActivityFeedSettings;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

/** @return array{User, User, Pirep} the PIREP owner, another pilot, the PIREP */
function reactionFlight(): array
{
    [$owner, $other] = User::factory()->count(2)->create();

    return [$owner, $other, Pirep::factory()->create(['user_id' => $owner->id])];
}

function react(User $user, string $type, int|string $id, string $key = 'heart'): void
{
    app(ToggleReaction::class)->handle($user, $type, (string) $id, $key);
}

it('toggles, keeping one row per pilot and emoji and several emoji per thing', function (): void {
    [, $other, $pirep] = reactionFlight();

    react($other, 'pirep', $pirep->id);
    react($other, 'pirep', $pirep->id, 'rocket');
    expect(UserReaction::query()->pluck('reaction')->all())->toBe(['heart', 'rocket']);

    react($other, 'pirep', $pirep->id);
    expect(UserReaction::query()->pluck('reaction')->all())->toBe(['rocket']);

    $this->actingAs($other);
    Livewire::test(ReactionBar::class, ['type' => 'pirep', 'target' => $pirep->id])
        ->assertSeeHtml('aria-label="Rocket: 1"')
        ->assertSeeHtml('aria-pressed="true"')
        ->assertSee("getElementById('vms-reaction-picker')", false)
        ->call('toggle', 'rocket')
        ->assertDontSeeHtml('aria-label="Rocket: 1"');

    // The picker, once per page: our set, not TallStackUI's icons
    expect(Blade::render("@include('livewire.reactions.poller')"))
        ->toContain('id="vms-reaction-picker"', 'data-reaction="confused"')->not->toContain('1f92f');

    // The unique index, which createOrFirst rests on
    $row = ['user_id' => $other->id, 'reactable_type' => 'pirep', 'reactable_id' => $pirep->id, 'reaction' => 'eyes'];
    UserReaction::query()->create($row);
    expect(fn () => UserReaction::query()->create($row))
        ->toThrow(UniqueConstraintViolationException::class);
});

it('lets only an active pilot react, with a listed key, on a thing they may see', function (): void {
    [$owner, $other, $pirep] = reactionFlight();
    $comment = app(PostComment::class)->handle($owner, $pirep, 'Nice');
    $comment->forceFill(['hidden_at' => now()])->save();
    $inactive = User::factory()->create(['state' => UserState::ON_LEAVE]);
    $gone = Pirep::factory()->create(['user_id' => $owner->id]);
    $orphan = app(PostComment::class)->handle($owner, $gone, 'Gone');
    $gone->delete();
    $suspended = User::factory()->create(['state' => UserState::SUSPENDED]);
    $unseen = FeedEntry::factory()->create(['user_id' => $suspended->id]);

    $mine = Airline::factory()->create(['logo' => 'https://example.com/a.png']);
    $theirs = Airline::factory()->create(['logo' => 'https://example.com/b.png']);
    $other->update(['airline_id' => $mine->id]);
    $other->refresh();

    foreach ([
        [$inactive, 'pirep', $pirep->id, 'heart'],
        [$other, 'pirep', $pirep->id, 'poop'],
        [$other, 'pirep', $pirep->id, 'airline:'.$theirs->id],
        [$other, 'comment', $comment->id, 'heart'],
        [$other, 'news', '1', 'heart'],
        [$other, 'pirep', $gone->id, 'heart'],
        [$other, 'comment', $orphan->id, 'heart'],
        [$other, 'feed_entry', $unseen->id, 'heart'],
    ] as [$user, $type, $id, $key]) {
        expect(fn () => react($user, $type, $id, $key))->toThrow(AuthorizationException::class);
    }

    react($other, 'pirep', $pirep->id, 'airline:'.$mine->id);
    expect(UserReaction::query()->count())->toBe(1);

    // A poll passes over junk and loads nothing the pilot may not see
    $this->actingAs($other);
    Livewire::test(ReactionBar::class, ['type' => 'pirep', 'target' => $pirep->id])
        ->dispatch('reactions-poll', keys: [['junk'], 'comment:'.$comment->id])
        ->assertOk();
    expect(app(ReactionSummaries::class)->get('comment', (string) $comment->id, $other))->toBeNull();

    // Another airline's logo is read-only, and an inactive pilot gets no buttons
    react($owner->fill(['airline_id' => $theirs->id]), 'pirep', $pirep->id, 'airline:'.$theirs->id);
    app()->forgetInstance(ReactionSummaries::class);
    Livewire::test(ReactionBar::class, ['type' => 'pirep', 'target' => $pirep->id])
        ->assertSeeHtml('role="img" aria-label="'.e($theirs->name).': 1"')
        ->assertDontSeeHtml('role="img" aria-label="'.e($mine->name).': 1"');
    $this->actingAs($inactive);
    Livewire::test(ReactionBar::class, ['type' => 'pirep', 'target' => $pirep->id])->assertDontSeeHtml('<button');
    UserReaction::query()->where('user_id', $owner->id)->delete();
    app()->forgetInstance(ReactionSummaries::class);
    auth()->logout();

    // Guests read comments only while the setting is on
    $shown = app(PostComment::class)->handle($owner, $pirep, 'Hi');
    app(ActivityFeedSettings::class)->fill(['guests_can_read_comments' => true])->save();
    expect(Reactables::visibleIds('comment', [$shown->id], null))->toBe([(string) $shown->id]);
    app(ActivityFeedSettings::class)->fill(['guests_can_read_comments' => false])->save();
    expect(Reactables::visibleIds('comment', [$shown->id], null))->toBe([]);

    // Guests see the count and get no buttons
    Livewire::test(ReactionBar::class, ['type' => 'pirep', 'target' => $pirep->id])
        ->assertSeeHtml('aria-label="'.e($mine->name).': 1"')
        ->assertDontSeeHtml('<button')
        ->call('toggle', 'heart')->assertForbidden();
});

it('loads the counts of every bar a poll names', function (): void {
    [$owner, $other, $pirep] = reactionFlight();
    $second = Pirep::factory()->create(['user_id' => $owner->id]);
    $this->actingAs($other);
    $bar = Livewire::test(ReactionBar::class, ['type' => 'pirep', 'target' => $pirep->id]);

    app()->forgetInstance(ReactionSummaries::class);
    $bar->dispatch('reactions-poll', keys: ['pirep:'.$second->id]);
    react($owner, 'pirep', $second->id);

    // Cached by the poll, so the later reaction is not in it
    expect(app(ReactionSummaries::class)->get('pirep', (string) $second->id, $other))->toBe([]);
});

it('sends one inbox message per thing while unread, and none for a repeat or its own', function (): void {
    [$owner, $other, $pirep] = reactionFlight();
    $third = User::factory()->create();

    react($owner, 'pirep', $pirep->id);
    expect(Inbox::query()->count())->toBe(0);

    react($other, 'pirep', $pirep->id);
    react($third, 'pirep', $pirep->id);
    expect(Inbox::query($owner)->count())->toBe(1);

    $this->actingAs($owner);
    Livewire::test(InboxPage::class)->assertSee('and 1 other reacted to your PIREP');
    $this->get(route('frontend.inbox.open', Inbox::query($owner)->sole()->id))->assertRedirect(url('pireps/'.$pirep->id));

    // Read by now: off and on again says nothing, a new emoji does
    react($other, 'pirep', $pirep->id);
    react($other, 'pirep', $pirep->id);
    expect(Inbox::query($owner)->count())->toBe(1);

    react($other, 'pirep', $pirep->id, 'eyes');
    expect(Inbox::query($owner)->count())->toBe(2);

    // Gone from the owner's sight: the message leads nowhere
    $pirep->delete();
    $this->get(route('frontend.inbox.open', Inbox::query($owner)->firstOrFail()->id))->assertRedirect(route('frontend.inbox.index'));
});

it('deletes reactions with the thing, and keeps them on a soft delete', function (): void {
    [$owner, $other, $pirep] = reactionFlight();
    $comment = app(PostComment::class)->handle($owner, $pirep, 'Nice');
    $entry = FeedEntry::factory()->create(['user_id' => $owner->id]);
    $award = UserAward::query()->create(['user_id' => $owner->id, 'award_id' => Award::factory()->create()->id]);
    $count = fn (): array => UserReaction::query()->orderBy('reactable_type')->pluck('reactable_type')->all();

    // The factory's entry has no subject of its own; point it at the PIREP
    $entry->update(['subject_type' => 'pirep', 'subject_id' => $pirep->id]);

    foreach (['pirep' => $pirep->id, 'comment' => $comment->id, 'feed_entry' => $entry->id, 'user_award' => $award->id] as $type => $id) {
        react($other, $type, $id);
    }

    $comment->delete();
    expect($count())->toHaveCount(4);

    AwardRemoved::dispatch($award);
    expect($count())->toBe(['comment', 'feed_entry', 'pirep']);

    app(ForgetEntries::class)->handle($pirep);
    expect($count())->toBe(['comment', 'pirep']);

    app(PirepService::class)->delete($pirep);
    expect($count())->toBe([]);

    // A hard-deleted pilot takes the reactions on their comments and feed entries
    $leaver = User::factory()->create();
    $said = app(PostComment::class)->handle($leaver, Pirep::factory()->create(['user_id' => $other->id]), 'Bye');
    $news = FeedEntry::factory()->create(['user_id' => $leaver->id]);
    react($other, 'comment', $said->id);
    react($other, 'feed_entry', $news->id);
    $leaver->forceDelete();
    expect($count())->toBe([]);
});

it('queries no more for five feed bars than for one', function (): void {
    [$owner, $other] = reactionFlight();
    FeedEntry::factory()->count(5)->sequence(fn ($sequence): array => ['occurrence' => (string) $sequence->index])->create(['user_id' => $owner->id, 'listener' => 'pilot.joined', 'subject_type' => 'user', 'subject_id' => (string) $owner->id]);
    $this->actingAs($other);

    $events = app(Feed::class)->latest($other);
    FeedEntry::query()->get()->each(fn (FeedEntry $entry) => react($owner, 'feed_entry', $entry->id));
    expect($events)->toHaveCount(5);

    $queries = function (array $events): int {
        app()->forgetInstance(ReactionSummaries::class);
        DB::flushQueryLog();
        DB::enableQueryLog();
        Blade::render('<x-vms::feed.timeline :events="$events" />', ['events' => $events]);

        return count(DB::getQueryLog());
    };

    // The first render warms settings and permissions
    $queries($events);

    expect($queries($events))->toBe($queries([$events[0]]));
});
