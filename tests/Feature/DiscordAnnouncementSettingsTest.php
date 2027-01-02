<?php

declare(strict_types=1);

use App\Events\NewsAdded;
use App\Events\NewsUpdated;
use App\Features\Tour\Events\TourCompleted;
use App\Features\Tour\Models\UserTour;
use App\Models\News;
use App\Models\User;
use App\Models\UserIdentity;
use App\Notifications\Messages\Broadcast;
use App\Notifications\Messages\Broadcast\UserRegistered;
use App\Notifications\Notifiables\PublicBroadcast;
use App\Notifications\Notifiables\StaffBroadcast;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Notification;

// --- News and new pilots -----------------------------------------------------

it('posts news to Discord unless the setting is off', function (string $event): void {
    Notification::fake();
    $news = News::factory()->create(['public' => true]);

    updateSetting('notifications.discord_news', false);
    event(new $event($news));
    Notification::assertNotSentTo(app(PublicBroadcast::class), Broadcast\NewsAdded::class);

    updateSetting('notifications.discord_news', true);
    event(new $event($news));
    Notification::assertSentTo(app(PublicBroadcast::class), Broadcast\NewsAdded::class);
})->with([NewsAdded::class, NewsUpdated::class]);

it('posts new pilots to the staff channel unless the setting is off', function (): void {
    Notification::fake();
    $user = User::factory()->create(['flights' => 0]);

    updateSetting('notifications.discord_user_registered', false);
    event(new Verified($user));
    Notification::assertNotSentTo(app(StaffBroadcast::class), UserRegistered::class);

    updateSetting('notifications.discord_user_registered', true);
    event(new Verified($user));
    Notification::assertSentTo(app(StaffBroadcast::class), UserRegistered::class);
});

// --- Tours -------------------------------------------------------------------

it('posts a completed tour to the public channel unless the setting is off', function (): void {
    Notification::fake();
    $tour = UserTour::factory()->completed()->create();

    updateSetting('notifications.discord_tour_completed', false);
    event(new TourCompleted($tour));
    Notification::assertNotSentTo(app(PublicBroadcast::class), Broadcast\TourCompleted::class);

    updateSetting('notifications.discord_tour_completed', true);
    event(new TourCompleted($tour));
    Notification::assertSentTo(app(PublicBroadcast::class), Broadcast\TourCompleted::class);
});

it('names the tour and the pilot who completed it', function (): void {
    $user = User::factory()->create();
    UserIdentity::query()->create([
        'user_id'          => $user->id,
        'connection_id'    => 'discord',
        'provider_user_id' => '555',
    ]);
    $tour = UserTour::factory()->completed()->create(['user_id' => $user->id, 'name' => 'Alpine Tour']);

    $message = new Broadcast\TourCompleted($tour)->toDiscord(app(PublicBroadcast::class));
    $message->validate();

    $embed = discordEmbed($message);

    expect($embed['title'])->toContain('Alpine Tour')
        ->and($embed['description'])->toContain('<@555>')
        ->and($embed['author']['name'])->toBe($user->ident.' - '.$user->name_private)
        ->and($embed['url'])->toBe(route('frontend.tours.show', $tour->bundle_id))
        ->and(discordEmbedFields($message)['Legs'])->toBe('3');
});

it('does not post a tour whose pilot is gone', function (): void {
    Notification::fake();
    $tour = UserTour::factory()->completed()->create();
    $tour->setRelation('user', null);

    event(new TourCompleted($tour));

    Notification::assertNotSentTo(app(PublicBroadcast::class), Broadcast\TourCompleted::class);
});
