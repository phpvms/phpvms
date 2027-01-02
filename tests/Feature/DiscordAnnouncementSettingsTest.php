<?php

declare(strict_types=1);

use App\Enums\UserState;
use App\Events\CronMonthly;
use App\Events\NewsAdded;
use App\Events\NewsUpdated;
use App\Features\Tour\Events\TourCompleted;
use App\Features\Tour\Models\UserTour;
use App\Models\Airline;
use App\Models\News;
use App\Models\User;
use App\Models\UserIdentity;
use App\Notifications\Messages\Broadcast;
use App\Notifications\Messages\Broadcast\MonthlyFinances;
use App\Notifications\Messages\Broadcast\UserRegistered;
use App\Notifications\Notifiables\PublicBroadcast;
use App\Notifications\Notifiables\StaffBroadcast;
use Arthurpar06\DiscordNotifier\Embeds\DiscordEmbed;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;

/**
 * The description of the finance report the staff channel was sent.
 */
function sentFinanceReport(): string
{
    $description = '';

    Notification::assertSentTo(
        app(StaffBroadcast::class),
        MonthlyFinances::class,
        function (MonthlyFinances $notification) use (&$description): bool {
            $message = $notification->toDiscord(app(StaffBroadcast::class));
            $message->validate();

            $description = discordEmbed($message)['description'];

            return true;
        },
    );

    return $description;
}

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

it('shortens a tour name that does not fit the embed title', function (): void {
    $tour = UserTour::factory()->completed()->create();
    // Not saved: only SQLite stores a name this long.
    $tour->name = str_repeat('a', 255);

    $message = new Broadcast\TourCompleted($tour)->toDiscord(app(PublicBroadcast::class));
    $message->validate();

    expect(discordEmbed($message)['title'])->toEndWith('…');
});

it('does not post a tour whose pilot is deleted before the queued post is sent', function (Closure $delete): void {
    Http::fake();
    updateSetting('notifications.discord_public_route', 'https://discord.com/api/webhooks/123/abc');
    $tour = UserTour::factory()->completed()->create();
    $post = new Broadcast\TourCompleted($tour);

    $delete($tour->user);
    $tour->unsetRelation('user');
    Notification::send([app(PublicBroadcast::class)], $post);

    Http::assertNothingSent();
})->with([
    'removed'           => [fn (User $user) => $user->delete()],
    'marked as deleted' => [fn (User $user) => $user->update(['state' => UserState::DELETED])],
]);

// --- Monthly finances --------------------------------------------------------

it('keeps the finance report off by default', function (): void {
    Notification::fake();
    financeTx(Airline::factory()->create()->journal, ['credit' => 1000, 'post_date' => now()->subMonthNoOverflow()->toDateString()]);

    event(new CronMonthly());

    Notification::assertNothingSentTo(app(StaffBroadcast::class));
});

it('reports last month for each airline to the staff channel only', function (): void {
    Notification::fake();
    updateSetting('notifications.discord_monthly_finances', true);
    $this->travelTo('2026-03-31 00:00:00');

    $profit = Airline::factory()->create(['icao' => 'AAA', 'name' => 'Alpha']);
    $loss = Airline::factory()->create(['icao' => 'BBB', 'name' => 'Bravo']);
    Airline::factory()->create(['icao' => 'CCC', 'name' => 'Idle']);

    financeTx($profit->journal, ['credit' => 150000, 'post_date' => '2026-02-01']);
    financeTx($profit->journal, ['debit' => 50000, 'post_date' => '2026-02-28']);
    financeTx($profit->journal, ['credit' => 999900, 'post_date' => '2026-01-31']);
    financeTx($profit->journal, ['credit' => 999900, 'post_date' => '2026-03-01']);
    financeTx($loss->journal, ['credit' => 10000, 'post_date' => '2026-02-10']);
    financeTx($loss->journal, ['debit' => 30000, 'post_date' => '2026-02-10']);

    event(new CronMonthly());

    $lines = explode("\n", sentFinanceReport());

    expect($lines)->toHaveCount(2)
        ->and($lines[0])->toContain('Alpha', '$1,500.00', '$500.00', '$1,000.00')
        ->and($lines[1])->toContain('Bravo', '$100.00', '$300.00', '-$200.00');
    Notification::assertNotSentTo(app(PublicBroadcast::class), MonthlyFinances::class);
});

it('keeps currencies apart and includes airlines deleted since', function (): void {
    Notification::fake();
    updateSetting('notifications.discord_monthly_finances', true);
    $day = now()->subMonthNoOverflow()->toDateString();

    $airline = Airline::factory()->create();
    financeTx($airline->journal, ['credit' => 10000, 'post_date' => $day]);
    financeTx($airline->journal, ['credit' => 20000, 'currency' => 'EUR', 'post_date' => $day]);
    $airline->delete();

    event(new CronMonthly());

    expect(sentFinanceReport())->toContain('$100.00', '€200,00');
});

it('sends no finance report for a month without transactions', function (): void {
    Notification::fake();
    updateSetting('notifications.discord_monthly_finances', true);
    Airline::factory()->create();

    event(new CronMonthly());

    Notification::assertNothingSentTo(app(StaffBroadcast::class));
});

it('titles the finance report with the month', function (): void {
    $message = new MonthlyFinances('2026-02', [
        ['airline' => 'Alpha', 'currency' => 'USD', 'credits' => 1, 'debits' => 0, 'net' => 1],
    ])->toDiscord(app(StaffBroadcast::class));

    expect(discordEmbed($message)['title'])->toContain('February 2026');
});

it('tells currencies that share a symbol apart', function (): void {
    $row = ['airline' => 'Alpha', 'credits' => 100, 'debits' => 0, 'net' => 100];

    $message = new MonthlyFinances('2026-02', [
        [...$row, 'currency' => 'USD'],
        [...$row, 'currency' => 'CAD'],
    ])->toDiscord(app(StaffBroadcast::class));
    $lines = explode("\n", (string) discordEmbed($message)['description']);

    expect($lines[0])->toContain('USD')
        ->and($lines[1])->toContain('CAD');
});

it('drops whole lines when the finance report is over the embed limit', function (): void {
    $rows = array_fill(0, 200, ['airline' => str_repeat('Long name ', 5), 'currency' => 'USD', 'credits' => 1, 'debits' => 0, 'net' => 1]);

    $message = new MonthlyFinances('2026-02', $rows)->toDiscord(app(StaffBroadcast::class));
    $message->validate();

    $lines = explode("\n", (string) discordEmbed($message)['description']);

    expect(mb_strlen(implode("\n", $lines)))->toBeLessThanOrEqual(DiscordEmbed::MAX_DESCRIPTION)
        ->and(array_pop($lines))->toBe('…')
        ->and(array_unique($lines))->toHaveCount(1);
});
