<?php

declare(strict_types=1);

use App\Features\Addons\AddonAutoLoader;
use App\Features\Addons\Support\BootCache;
use App\Models\Addon;
use App\Models\User;
use Database\Seeders\RolesPermissionsSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Modules\AddonManager\Filament\Pages\Addons as AddonsPage;
use Modules\AddonManager\Jobs\InstallAddonJob;
use Modules\AddonManager\Support\InstallProgress;

beforeEach(function (): void {
    Cache::flush();
    app(BootCache::class)->delete();
    $this->artisan('phpvms:addons-prime')->assertSuccessful();
    app(AddonAutoLoader::class)->register(app());

    $this->seed(RolesPermissionsSeeder::class);
    $this->actingAs($this->admin = createAdminUser());
    Addon::factory()->create(['name' => 'ACARS', 'registry_id' => 'acme/acars', 'version' => '0.9.11', 'enabled' => true]);
    Http::fake([
        '*/packages' => Http::response(['data' => [['registry_id' => 'acme/acars', 'name' => 'ACARS', 'version' => '0.9.12', 'release_id' => 'r1']]]),
        '*'          => Http::response('', 500),
    ]);
});

it('keeps a failed update on the page until it is closed', function (): void {
    Livewire::test(AddonsPage::class)
        ->callAction(TestAction::make('install')->table('acme/acars'));

    $page = Livewire::test(AddonsPage::class)
        ->assertSee('Update failed')
        ->assertSee('Retry');
    Notification::assertNotified('ACARS: Update failed');

    expect(DB::table('notifications')->where('notifiable_id', $this->admin->id)->value('data'))->toContain('Addon update failed');

    $page->dispatch('notificationsClosed', ids: ['addon-failed:acme/acars']);

    expect(InstallProgress::get('acme/acars'))->toBeNull();
});

it('shows a viewer the reason on the card only', function (): void {
    InstallProgress::set('acme/acars', 'error', 100, 'Checksum mismatch', true);
    $this->actingAs(User::factory()->create()->givePermissionTo('view:modules'));

    Livewire::test(AddonsPage::class)->assertSee('Checksum mismatch');

    Notification::assertNotNotified('ACARS: Update failed');
});

it('hides signed URLs in the reason', function (): void {
    expect(InstallProgress::fail('acme/acars', 'Download failed (HTTP 403): https://user:pw@cdn.test/a.zip?X-Signature=abc'))
        ->toBe('Download failed (HTTP 403): https://cdn.test/…');
});

it('says so when the lock would drop the update', function (): void {
    $job = new InstallAddonJob('acme/acars', '0.9.12', false, $this->admin->id);
    Cache::lock($job->middleware()[0]->getLockKey($job), 600)->get();

    Livewire::test(AddonsPage::class)
        ->callAction(TestAction::make('install')->table('acme/acars'));

    expect(InstallProgress::get('acme/acars'))->toMatchArray(['status' => 'error', 'update' => true])
        ->and(InstallProgress::get('acme/acars')['message'])->toContain('holds the lock');
});

it('turns an install that stopped reporting into an error', function (): void {
    InstallProgress::set('acme/acars', 'migrating', 85, 'Running migrations…', true);
    $this->travel(11)->minutes();

    expect(InstallProgress::get('acme/acars')['status'])->toBe('error');
});

it('still reports a stopped install to someone who comes back much later', function (): void {
    InstallProgress::set('acme/acars', 'migrating', 85, 'Running migrations…', true);
    $this->travel(2)->hours();

    expect(InstallProgress::get('acme/acars')['status'])->toBe('error');
});

it('does not fail an install that is still waiting in the queue', function (): void {
    InstallProgress::set('acme/acars', 'queued', 5, 'Queued…', true);
    $this->travel(11)->minutes();

    expect(InstallProgress::get('acme/acars')['status'])->toBe('queued');
});
