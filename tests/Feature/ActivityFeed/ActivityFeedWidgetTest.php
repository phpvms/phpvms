<?php

declare(strict_types=1);

use App\Features\ActivityFeed\Models\FeedEntry;
use App\Features\Dashboard\Livewire\ActivityFeed;
use App\Models\User;
use Livewire\Livewire;

it('shows 15 entries a page, and the rest on page 2', function (): void {
    $viewer = User::factory()->create();
    FeedEntry::query()->delete();

    foreach (User::factory()->count(16)->create() as $pilot) {
        FeedEntry::query()->create([
            'listener'     => 'pilot.joined',
            'user_id'      => $pilot->id,
            'subject_type' => FeedEntry::typeFor($pilot),
            'subject_id'   => (string) $pilot->id,
            'occurrence'   => '',
        ]);
    }

    Livewire::withoutLazyLoading()->actingAs($viewer)->test(ActivityFeed::class)
        ->assertViewHas('events', fn ($events): bool => count($events->items()) === 15)
        ->call('gotoPage', 2)
        ->assertViewHas('events', fn ($events): bool => count($events->items()) === 1);
});
