<?php

declare(strict_types=1);

use App\Enums\UserState;
use App\Features\ActivityFeed\Models\FeedEntry;
use App\Features\ActivityFeed\Queries\Feed;
use App\Http\Data\ActivityEventData;
use App\Models\User;

/** A feed entry about the pilot themselves, as pilot.joined records it. */
function feedEntryFor(User $user, string $listener = 'pilot.joined'): FeedEntry
{
    return FeedEntry::query()->create([
        'listener'     => $listener,
        'user_id'      => $user->id,
        'subject_type' => FeedEntry::typeFor($user),
        'subject_id'   => (string) $user->id,
        'occurrence'   => '',
    ]);
}

/** @return list<string> the listener keys a viewer sees, newest first */
function feedKeysSeenBy(?User $viewer): array
{
    return array_map(fn (ActivityEventData $e): string => $e->type, app(Feed::class)->latest($viewer));
}

beforeEach(fn () => FeedEntry::query()->delete());

it('hides pilots who are not active or on leave, and never shows status entries', function (): void {
    $viewer = User::factory()->create();
    $shown = [];
    foreach ([UserState::ACTIVE, UserState::ON_LEAVE, UserState::SUSPENDED, UserState::PENDING] as $state) {
        $entry = feedEntryFor(User::factory()->create(['state' => $state]));
        if (in_array($state, [UserState::ACTIVE, UserState::ON_LEAVE], true)) {
            $shown[] = (string) $entry->id;
        }
    }
    feedEntryFor(User::factory()->create(), 'pirep.accepted');

    $ids = array_map(fn (ActivityEventData $e): string => $e->id, app(Feed::class)->latest($viewer));

    expect($ids)->toEqualCanonicalizing($shown);
});

it('shows guests nothing unless the setting is on, and never bids', function (): void {
    $pilot = User::factory()->create();
    feedEntryFor($pilot);
    feedEntryFor($pilot, 'bid.placed')->update(['data' => ['flight' => 'VMS100', 'dpt' => 'KJFK', 'arr' => 'EGLL']]);

    expect(feedKeysSeenBy(null))->toBe([]);

    updateSetting('activity_feed.public_permalinks', true);

    expect(feedKeysSeenBy(null))->toBe(['pilot.joined'])
        ->and(feedKeysSeenBy($pilot))->toEqualCanonicalizing(['pilot.joined', 'bid.placed']);
});

it('serves the permalink to pilots, sends guests to log in, and 404s a hidden entry', function (): void {
    $entry = feedEntryFor($pilot = User::factory()->create());
    $hidden = feedEntryFor(User::factory()->create(['state' => UserState::SUSPENDED]));

    $this->get(route('frontend.feed.show', $entry->id))->assertRedirect();
    $this->actingAs($pilot)->get(route('frontend.feed.show', $entry->id))->assertOk()->assertSee(route('frontend.feed.show', $entry->id));
    $this->actingAs($pilot)->get(route('frontend.feed.show', $hidden->id))->assertNotFound();
});
