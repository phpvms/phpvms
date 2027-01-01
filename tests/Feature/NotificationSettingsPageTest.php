<?php

declare(strict_types=1);

use App\Filament\Pages\NotificationSettings;
use App\Filament\Pages\Settings;
use App\Models\News;
use App\Models\Permission;
use App\Models\Pirep;
use App\Models\Role;
use App\Models\User;
use App\Notifications\DiscordEmbedColor;
use App\Notifications\Messages\Broadcast\NewsAdded;
use App\Notifications\Messages\Broadcast\PirepDiverted;
use App\Notifications\Notifiables\PublicBroadcast;
use App\Services\PermissionRegistry;
use Database\Seeders\RolesPermissionsSeeder;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    $this->actingAs(createAdminUser());
});

it('holds the notification settings instead of the Settings page', function (): void {
    Livewire::test(NotificationSettings::class)
        ->assertSuccessful()
        ->assertSeeHtml('id="settings-discord"')
        ->assertSeeHtml('id="settings-mail"')
        ->assertDontSeeHtml('id="settings-general"')
        ->assertSet('data.notifications.discord_color_success', '#0B6623')
        ->assertSet('data.notifications.mail_news', true);

    Livewire::test(Settings::class)
        ->assertSuccessful()
        ->assertSet('data.notifications', null)
        ->assertDontSeeHtml('id="settings-discord"');
});

it('sends embeds in the colours saved on the page', function (): void {
    Livewire::test(NotificationSettings::class)
        ->set('data.notifications.discord_color_success', '#123456')
        ->set('data.notifications.discord_color_error', '#abcdef')
        ->call('save')
        ->assertHasNoFormErrors();

    $news = discordEmbed(new NewsAdded(News::factory()->create())->toDiscord(app(PublicBroadcast::class)));
    $diverted = discordEmbed(new PirepDiverted(Pirep::factory()->create())->toDiscord(app(PublicBroadcast::class)));

    expect($news['color'])->toBe(0x123456)
        ->and($diverted['color'])->toBe(0xABCDEF)
        ->and(DiscordEmbedColor::Warning->resolve())->toBe(DiscordEmbedColor::Warning->value);
});

it('saves only the section whose save was used', function (): void {
    Livewire::test(NotificationSettings::class)
        ->set('data.notifications.discord_color_success', '#123456')
        ->set('data.notifications.mail_news', false)
        ->callAction(TestAction::make('saveSection-settings-mail')->schemaComponent('settings-mail', schema: 'form'));

    expect(setting('notifications.mail_news'))->toBeFalse()
        ->and(setting('notifications.discord_color_success'))->toBe('#0B6623');
});

it('rejects a value that is not a hex colour', function (?string $color): void {
    Livewire::test(NotificationSettings::class)
        ->set('data.notifications.discord_color_success', $color)
        ->call('save')
        ->assertHasFormErrors(['notifications.discord_color_success']);
})->with(['green', '#fff', '', null]);

it('defaults every colour to the built-in palette', function (DiscordEmbedColor $color): void {
    expect($color->resolve())->toBe($color->value);
})->with(DiscordEmbedColor::cases());

it('falls back to the default when the stored colour is unusable', function (): void {
    setting_save('notifications.discord_color_error', 'red');

    expect(DiscordEmbedColor::Error->resolve())->toBe(DiscordEmbedColor::Error->value);
});

it('has its own view and edit permissions', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);
    expect(NotificationSettings::canAccess())->toBeFalse();

    $user->givePermissionTo('view:notification-settings');
    expect(NotificationSettings::canAccess())->toBeTrue()
        ->and(Settings::canAccess())->toBeFalse();

    Livewire::test(NotificationSettings::class)->call('save')->assertForbidden();
});

it('grants the page to whoever had the matching Settings permission', function (): void {
    $viewer = Role::create(['name' => 'viewer', 'guard_name' => 'web']);
    $viewer->givePermissionTo('view:settings');

    $editor = User::factory()->create();
    $editor->givePermissionTo(['view:settings', 'edit:settings']);

    $bystander = Role::create(['name' => 'crew', 'guard_name' => 'web']);
    Permission::where('name', 'like', '%:notification-settings')->get()->each->delete();

    $migration = require base_path('database/migrations_data/2027_01_02_000000_grant_notification_settings_permissions.php');
    $migration->up();
    $migration->up();

    expect($viewer->fresh()->permissions->pluck('name')->all())->toEqualCanonicalizing(['view:settings', 'view:notification-settings'])
        ->and($editor->fresh()->can('edit:notification-settings'))->toBeTrue()
        ->and($bystander->fresh()->permissions)->toBeEmpty();
});

it('translates its group in the role permissions', function (): void {
    app()->setLocale('fr');

    $group = collect(app(PermissionRegistry::class)->grouped())->firstWhere('key', 'page:notification-settings');

    expect($group['label'])->toBe('Paramètres de notification');
});
