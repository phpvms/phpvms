<?php

declare(strict_types=1);

use App\Features\ActivityFeed\Actions\RecordEntry;
use App\Features\ActivityFeed\Filament\Pages\FeedListeners;
use App\Features\ActivityFeed\Models\FeedEntry;
use App\Features\ActivityFeed\Models\FeedListener;
use App\Models\User;
use Database\Seeders\RolesPermissionsSeeder;
use Livewire\Livewire;

it('records and backfills a key with no row, and skips a key switched off', function (): void {
    $user = User::factory()->create();
    FeedListener::query()->create(['key' => 'addon.off', 'enabled' => false]);

    $record = app(RecordEntry::class);

    expect($record->handle('addon.on', $user, $user->id))->toBeInstanceOf(FeedEntry::class)
        ->and($record->handle('addon.off', $user, $user->id))->toBeNull()
        ->and(FeedEntry::query()->pluck('listener')->all())->toBe(['addon.on']);

    $joined = fn (): bool => FeedEntry::query()->where('listener', 'pilot.joined')->exists();

    FeedEntry::query()->delete();
    $this->artisan('phpvms:backfill-activity-feed')->assertSuccessful();
    expect($joined())->toBeTrue();

    FeedEntry::query()->delete();
    FeedListener::query()->create(['key' => 'pilot.joined', 'enabled' => false]);
    $this->artisan('phpvms:backfill-activity-feed')->assertSuccessful();
    expect($joined())->toBeFalse();
});

it('lets staff switch core and addon keys off and back on', function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    $this->actingAs(createAdminUser());
    // A key that is a prefix of another must keep its own toggle.
    FeedEntry::factory()->create(['listener' => 'addon.event']);
    FeedEntry::factory()->create(['listener' => 'addon.event.done']);
    $field = fn (string $key): string => 'data.k'.bin2hex($key);

    Livewire::test(FeedListeners::class)
        ->assertSet($field('addon.event'), true)
        ->assertSet($field('addon.event.done'), true)
        ->set($field('addon.event'), false)
        ->set($field('bid.placed'), false)
        ->call('save');

    expect(FeedListener::isOn('addon.event'))->toBeFalse()
        ->and(FeedListener::isOn('addon.event.done'))->toBeTrue()
        ->and(FeedListener::isOn('bid.placed'))->toBeFalse()
        ->and(FeedListener::isOn('pilot.joined'))->toBeTrue();

    Livewire::test(FeedListeners::class)
        ->assertSet($field('bid.placed'), false)
        ->set($field('bid.placed'), true)
        ->call('save');

    expect(FeedListener::isOn('bid.placed'))->toBeTrue();
});
