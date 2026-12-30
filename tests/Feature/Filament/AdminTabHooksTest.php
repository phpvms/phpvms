<?php

declare(strict_types=1);

use App\Features\AdminTabs\AdminTab;
use App\Features\AdminTabs\Livewire\AddonTabPanel;
use App\Features\Hooks\Facades\Hooks;
use App\Features\Hooks\Fill;
use App\Filament\Pages\Finances;
use App\Filament\Resources\Airports\Pages\EditAirport;
use App\Filament\Resources\Pireps\Pages\ListPireps;
use App\Filament\Resources\Pireps\Pages\ViewPirep;
use App\Filament\Resources\Subfleets\Pages\ListSubfleets;
use App\Filament\Resources\Subfleets\Resources\Aircraft\Pages\EditAircraft;
use App\Hooks\Filters\FilterAdminListTabs;
use App\Hooks\Filters\FilterAdminPageTabs;
use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\Pirep;
use App\Models\Subfleet;
use App\Models\User;
use Database\Seeders\RolesPermissionsSeeder;
use Filament\Facades\Filament;
use Filament\Schemas\Components\Tabs\Tab;
use Livewire\Livewire;

class AdminPageTabProbe
{
    /** @var list<AdminTab> */
    public static array $tabs = [];

    public function handle(FilterAdminPageTabs $hook): array
    {
        return [...$hook->value, ...self::$tabs];
    }
}

class AdminListTabProbe
{
    public function handle(FilterAdminListTabs $hook): array
    {
        return [...$hook->value, 'acme.none' => Tab::make('ZZ-LIST-TAB')];
    }
}

beforeEach(function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    $this->actingAs(createAdminUser());

    AdminPageTabProbe::$tabs = [new AdminTab('acme.wear', 'ZZ-ADDON-TAB', Fill::html('TAB-PANEL-OK'), badge: 7)];
    Hooks::listen(FilterAdminPageTabs::class, AdminPageTabProbe::class);
});

it('adds a tab to an edit page, without the save bar', function (): void {
    $airport = Airport::factory()->create();

    $page = Livewire::test(EditAirport::class, ['record' => $airport->getRouteKey()])
        ->assertSee('ZZ-ADDON-TAB')
        ->assertSee('save-bar-ctn', false);

    expect(array_keys(invade($page->instance())->getTabComponents()))->toBe(['', 'runways', 'expenses', 'files', 'acme.wear']);

    $page->set('activeRelationManager', 'runways')
        ->assertSet('activeRelationManager', 'runways')
        ->set('activeRelationManager', 'acme.wear')
        ->assertSet('activeRelationManager', 'acme.wear')
        ->assertDontSee('save-bar-ctn', false);

    Livewire::withoutLazyLoading()
        ->test(AddonTabPanel::class, ['page' => EditAirport::class, 'record' => $airport, 'tab' => 'acme.wear'])
        ->assertSee('TAB-PANEL-OK');
});

it('keeps unsaved changes and hides the save bar across a visit to an addon tab', function (): void {
    $aircraft = Aircraft::factory()->create();

    Livewire::test(EditAircraft::class, ['record' => $aircraft->getRouteKey(), 'parentRecord' => $aircraft->subfleet])
        ->set('data.fin', 'ZZ-UNSAVED')
        ->set('activeRelationManager', 'acme.wear')
        ->assertDontSee('save-bar-ctn', false)
        ->set('activeRelationManager')
        ->assertSee('save-bar-ctn', false)
        ->assertSet('data.fin', 'ZZ-UNSAVED');
});

it('contains a broken tab and serves no hidden or forbidden one', function (): void {
    AdminPageTabProbe::$tabs = [
        new AdminTab('acme.boom', 'Boom', Fill::view('acme::missing'), icon: 'no-such-icon'),
        new AdminTab('acme.hidden', 'ZZ-HIDDEN', Fill::html('TAB-PANEL-OK'), visible: false),
    ];
    $airport = Airport::factory()->create();
    $panel = fn (string $tab) => Livewire::withoutLazyLoading()
        ->test(AddonTabPanel::class, ['page' => EditAirport::class, 'record' => $airport, 'tab' => $tab]);

    $panel('acme.boom')->assertSee(__('filament.extension_tab_error'));
    $panel('acme.hidden')->assertDontSee('TAB-PANEL-OK');
    Livewire::withQueryParams(['relation' => 'acme.hidden'])
        ->test(EditAirport::class, ['record' => $airport->getRouteKey()])
        ->assertSet('activeRelationManager', null)
        ->assertDontSee('ZZ-HIDDEN');

    AdminPageTabProbe::$tabs = [new AdminTab('acme.wear', 'Wear', Fill::html('TAB-PANEL-OK'))];
    $this->actingAs(User::factory()->create());
    // Policies only apply while Filament serves a request.
    Filament::setServingStatus();
    $panel('acme.wear')->assertDontSee('TAB-PANEL-OK');
});

it('adds a tab to the PIREP view', function (): void {
    $pirep = Pirep::factory()->create();

    Livewire::test(ViewPirep::class, ['record' => $pirep->getRouteKey()])
        ->assertSee('ZZ-ADDON-TAB')
        ->assertSee('TAB-PANEL-OK');
});

it('adds a tab to Finances', function (): void {
    Livewire::test(Finances::class)->assertSee('ZZ-ADDON-TAB');

    Livewire::withQueryParams(['book' => 'acme.wear'])
        ->test(Finances::class)
        ->assertSet('book', 'acme.wear')
        ->assertSee('addon-tab-panel', false);
});

it('adds a filter tab to the PIREP list', function (): void {
    Hooks::listen(FilterAdminListTabs::class, AdminListTabProbe::class);

    Livewire::test(ListPireps::class)->assertSee('ZZ-LIST-TAB');
});

it('puts the Subfleets list and each addon tab on tabs, opened by the URL', function (): void {
    $subfleets = Subfleet::factory()->count(2)->create();

    Livewire::test(ListSubfleets::class)
        ->assertSee('ZZ-ADDON-TAB')
        ->assertCanSeeTableRecords($subfleets);

    Livewire::withQueryParams(['addon' => 'acme.wear'])
        ->test(ListSubfleets::class)
        ->assertSet('addonTab', 'acme.wear')
        ->assertSee('addon-tab-panel', false)
        // The header actions open their modals here.
        ->assertSee('filamentActionModals', false);

    Livewire::withQueryParams(['addon' => 'acme.unknown'])
        ->test(ListSubfleets::class)
        ->assertSet('addonTab', null)
        ->assertCanSeeTableRecords($subfleets);
});

it('shows the Subfleets list without a tab bar when no addon adds a tab', function (): void {
    AdminPageTabProbe::$tabs = [];
    $subfleets = Subfleet::factory()->count(2)->create();

    Livewire::test(ListSubfleets::class)
        ->assertCanSeeTableRecords($subfleets)
        ->assertDontSee('fi-sc-tabs', false);
});

it('serves a Subfleets addon tab only to a user who may see subfleets', function (): void {
    // Policies only apply while Filament serves a request.
    Filament::setServingStatus();
    $panel = fn () => Livewire::withoutLazyLoading()
        ->test(AddonTabPanel::class, ['page' => ListSubfleets::class, 'tab' => 'acme.wear']);

    $panel()->assertSee('TAB-PANEL-OK');
    $this->actingAs(User::factory()->create());
    $panel()->assertDontSee('TAB-PANEL-OK');
});
