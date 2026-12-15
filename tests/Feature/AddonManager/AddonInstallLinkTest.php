<?php

declare(strict_types=1);

use App\Features\Addons\AddonAutoLoader;
use App\Features\Addons\Support\BootCache;
use App\Models\Addon;
use App\Models\User;
use Database\Seeders\RolesPermissionsSeeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\AddonManager\Filament\Pages\Addons as AddonsPage;

/**
 * "Install to phpVMS" links: /admin/addons?tab=all&install=author/package[&version=x]
 * open the card's own Install modal (or its details) on load.
 */
beforeEach(function (): void {
    Cache::flush();

    app(BootCache::class)->delete();
    $this->artisan('phpvms:addons-prime')->assertSuccessful();
    app(AddonAutoLoader::class)->register(app());

    $this->seed(RolesPermissionsSeeder::class);
    $this->actingAs(createAdminUser());

    $this->modules = sys_get_temp_dir().'/addons-link-'.uniqid();
    File::ensureDirectoryExists($this->modules);
    Config::set('addons.paths.root', $this->modules);

    Addon::query()->delete();
    Addon::factory()->create([
        'name'        => 'vmsacars',
        'registry_id' => 'phpvms/acars',
        'version'     => '2.1.0',
        'enabled'     => true,
    ]);

    Http::fake(['*' => Http::response(['data' => [
        ['registryId' => 'phpvms/acars', 'name' => 'vmsACARS', 'versions' => ['php' => '8.0', 'phpvms' => '1.0'], 'version' => '2.2.0'],
        ['registryId' => 'acme/dispatch', 'name' => 'Dispatch', 'versions' => ['php' => '8.0', 'phpvms' => '1.0'], 'version' => '1.4.0'],
    ]], 200)]);
});

afterEach(function (): void {
    File::deleteDirectory($this->modules);
    app(BootCache::class)->delete();
});

/**
 * Open the page as an install link would, then run the wire:init step that
 * mounts the default action in the browser.
 *
 * @param array<string, string> $query
 */
function openInstallLink(array $query): Testable
{
    return Livewire::withQueryParams(['tab' => 'all', ...$query])
        ->test(AddonsPage::class)
        ->call('mountDefaultActions');
}

/**
 * The card action the link mounted, on which record. (assertActionMounted()
 * compares the whole context, which also carries Filament's mountedFromUrl.)
 */
function assertLinkOpened(Testable $page, string $action, string $record): Testable
{
    return $page
        ->assertSet('mountedActions.0.name', $action)
        ->assertSet('mountedActions.0.context.recordKey', $record);
}

it('opens the install modal for the linked add-on on the Browse tab', function (string $install): void {
    assertLinkOpened(openInstallLink(['install' => $install]), 'install', 'acme/dispatch')
        ->assertSet('activeTab', 'all')
        ->assertNotNotified();
})->with(['raw slash' => 'acme/dispatch', 'URL-encoded' => 'acme%2Fdispatch']);

it('shows a notice and no modal to a user who cannot edit add-ons', function (): void {
    $viewer = User::factory()->create()->givePermissionTo('view:modules');
    $this->actingAs($viewer);

    openInstallLink(['install' => 'acme/dispatch'])
        ->assertOk()
        ->assertNotified('You cannot install add-ons')
        ->assertSet('defaultTableAction', null)
        ->assertSet('mountedActions', []);
});

it('opens the details of an add-on that is already installed', function (): void {
    assertLinkOpened(openInstallLink(['install' => 'phpvms/acars']), 'peek', 'phpvms/acars')
        ->assertSet('activeTab', 'installed')
        ->assertSee('Update to v2.2.0');
});

it('says so when the linked add-on is not in the catalog', function (): void {
    openInstallLink(['install' => 'acme/nothing'])
        ->assertNotified('Add-on not found')
        ->assertSet('defaultTableAction', null);
});

it('rejects an add-on id that is not author/package', function (string $install): void {
    openInstallLink(['install' => $install])
        ->assertNotified('That install link is not valid')
        ->assertSet('defaultTableAction', null);
})->with(['no slash' => 'dispatch', 'path' => 'acme/dispatch/../x', 'markup' => '<b>a</b>/x']);

it('offers the current version when the link asks for another', function (): void {
    assertLinkOpened(openInstallLink(['install' => 'acme/dispatch', 'version' => '1.0.0']), 'install', 'acme/dispatch')
        ->assertNotified('Only the current version can be installed');
});

// Module pages are discovered when the app boots, before this file primes the
// addon cache, so /admin/addons has no route here. The guest redirect is the
// panel-wide Authenticate middleware, so another panel page with the same query
// exercises the same path.
it('sends a guest through login and back to the full link', function (): void {
    auth()->logout();
    $admin = createAdminUser();
    // Keys in sorted order: Request::fullUrl() sorts them when storing the intended URL.
    $link = '/admin/pireps?install=acme%2Fdispatch&tab=all&version=1.4.0';

    $this->get($link)->assertRedirect(route('login'));

    $this->post('/login', ['email' => $admin->email, 'password' => 'secret'])
        ->assertRedirect(url($link));
});
