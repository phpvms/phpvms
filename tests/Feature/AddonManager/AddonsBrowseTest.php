<?php

declare(strict_types=1);

use App\Features\Addons\AddonAutoLoader;
use App\Features\Addons\Support\BootCache;
use App\Models\Addon;
use Database\Seeders\RolesPermissionsSeeder;
use Filament\Facades\Filament;
use Filament\Navigation\NavigationItem;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Modules\AddonManager\Filament\Pages\Addons as AddonsPage;

beforeEach(function (): void {
    Cache::flush();

    app(BootCache::class)->delete();
    $this->artisan('phpvms:addons-prime')->assertSuccessful();
    app(AddonAutoLoader::class)->register(app());

    $this->seed(RolesPermissionsSeeder::class);
    $this->actingAs(createAdminUser());

    $this->modules = sys_get_temp_dir().'/addons-browse-'.uniqid();
    File::ensureDirectoryExists($this->modules);
    Config::set('addons.paths.root', $this->modules);

    Http::fake(['*' => Http::response(['data' => [
        ['registryId' => 'phpvms/acars', 'name' => 'vmsACARS', 'versions' => ['php' => '8.0', 'phpvms' => '1.0'], 'version' => '2.2.0'],
        ['registryId' => 'skyops/skybank', 'name' => 'SkyBank', 'versions' => ['php' => '8.0', 'phpvms' => '1.0'], 'version' => '1.0.3'],
    ]], 200)]);

    Addon::query()->delete();
    Addon::factory()->create(['name' => 'vmsacars', 'registry_id' => 'phpvms/acars', 'version' => '2.1.0']);
});

afterEach(function (): void {
    File::deleteDirectory($this->modules);
    app(BootCache::class)->delete();
});

it('lists only add-ons that are not installed on the Browse tab', function (): void {
    Livewire::test(AddonsPage::class)
        ->set('activeTab', 'all')
        ->assertCanSeeTableRecords(['skyops/skybank'])
        ->assertCanNotSeeTableRecords(['phpvms/acars']);
});

it('marks a bundled add-on the registry does not list as official', function (): void {
    Addon::factory()->create(['name' => 'Awards', 'registry_id' => 'phpvms/awards', 'bundled' => true]);

    $page = Livewire::test(AddonsPage::class)->instance();
    assert($page instanceof AddonsPage);

    $rows = $page->allEntries()->keyBy('id');

    expect($rows['phpvms/awards']['official'])->toBeTrue()
        ->and($rows['skyops/skybank']['official'])->toBeFalse();
});

it('adds a Browse nav entry under Installed that opens the Browse tab', function (): void {
    // Module pages are routed at panel boot, before the test enables the module.
    Filament::setCurrentPanel('admin');
    Route::get('admin/addons', fn (): string => '')->name('filament.admin.pages.addons');
    Route::getRoutes()->refreshNameLookups();

    $items = AddonsPage::getNavigationItems();

    expect(array_map(fn (NavigationItem $item): string => $item->getLabel(), $items))
        ->toBe([__('addon-manager::addons.installed_tab'), __('addon-manager::addons.browse_tab')])
        ->and($items[1]->getUrl())->toEndWith('/admin/addons?tab=all')
        // Off the page, so neither entry is highlighted.
        ->and($items[0]->isActive())->toBeFalse()
        ->and($items[1]->isActive())->toBeFalse();
});
