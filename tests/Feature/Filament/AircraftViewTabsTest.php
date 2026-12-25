<?php

declare(strict_types=1);

use App\Filament\Resources\Subfleets\Resources\Aircraft\AircraftResource;
use App\Filament\Resources\Subfleets\Resources\Aircraft\Pages\EditAircraft;
use App\Livewire\AircraftAddonTab;
use App\Models\Aircraft;
use App\Models\User;
use App\Support\AircraftView\AircraftViewTabRegistry;
use Database\Seeders\RolesPermissionsSeeder;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\View;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    $this->actingAs(createAdminUser());

    View::addNamespace('actabs', __DIR__.'/fixtures/aircraft-tabs');
    // An empty registry, whatever addons this checkout has enabled.
    app()->instance(AircraftViewTabRegistry::class, new AircraftViewTabRegistry());
});

function registerAircraftTab(array $tab = []): void
{
    app(AircraftViewTabRegistry::class)->register([
        'id'    => 'acme.wear',
        'label' => 'ZZ-WEAR-TAB',
        'view'  => 'actabs::ok',
        ...$tab,
    ]);
}

function aircraftPage(Aircraft $aircraft, ?string $relation = null): Testable
{
    return Livewire::withQueryParams(array_filter(['relation' => $relation]))->test(EditAircraft::class, [
        'record'       => $aircraft->getRouteKey(),
        'parentRecord' => $aircraft->subfleet,
    ]);
}

function aircraftPanel(Aircraft $aircraft): Testable
{
    return Livewire::withoutLazyLoading()->test(AircraftAddonTab::class, ['aircraft' => $aircraft, 'tab' => 'acme.wear']);
}

it('adds a linkable tab after Files', function (): void {
    registerAircraftTab(['badge' => fn (Aircraft $aircraft): int => 7]);
    $aircraft = Aircraft::factory()->create();

    $page = aircraftPage($aircraft)->assertSee('ZZ-WEAR-TAB')->assertSee('save-bar-ctn', false);

    $tabs = invade($page->instance())->getTabComponents();

    expect(array_keys($tabs))->toBe(['', 'expenses', 'files', 'acme.wear'])
        ->and($tabs['acme.wear']->getBadge())->toBe('7');

    aircraftPage($aircraft, 'acme.wear')
        ->assertSet('activeRelationManager', 'acme.wear')
        ->assertDontSee('save-bar-ctn', false);

    // A real page load: the panel is lazy, so its view cannot take over the page's layout.
    $this->actingAs(createAdminUser())
        ->get(AircraftResource::getUrl('edit', ['record' => $aircraft, 'subfleet' => $aircraft->subfleet]).'?relation=acme.wear')
        ->assertOk()
        ->assertDontSee('TAB-PANEL-OK');

    aircraftPanel($aircraft)->assertSee('TAB-PANEL-OK '.$aircraft->registration);
});

it('keeps unsaved changes and hides the save bar across a visit to an addon tab', function (): void {
    registerAircraftTab();

    aircraftPage(Aircraft::factory()->create())
        ->set('data.fin', 'ZZ-UNSAVED')
        ->set('activeRelationManager', 'acme.wear')
        ->assertDontSee('save-bar-ctn', false)
        ->set('activeRelationManager')
        ->assertSee('save-bar-ctn', false)
        ->assertSet('data.fin', 'ZZ-UNSAVED');
});

it('falls back to Details for a hidden or unknown tab', function (string $relation): void {
    registerAircraftTab(['visible' => fn (): bool => false]);

    $aircraft = Aircraft::factory()->create();

    // The panel asks again, so losing the permission after the page load hides its body.
    aircraftPanel($aircraft)->assertDontSee('TAB-PANEL-OK');

    aircraftPage($aircraft, $relation)
        ->assertSet('activeRelationManager', null)
        ->assertDontSee('ZZ-WEAR-TAB')
        ->assertSee('save-bar-ctn', false);
})->with(['acme.wear', 'acme.nothing']);

it('renders no panel for a user who may not edit the aircraft', function (): void {
    registerAircraftTab();
    $aircraft = Aircraft::factory()->create();

    $this->actingAs(User::factory()->create());
    // Policies only apply while Filament serves a request.
    Filament::setServingStatus();

    aircraftPanel($aircraft)->assertDontSee('TAB-PANEL-OK');
});

it('contains an addon view that throws or is missing', function (string $view): void {
    registerAircraftTab(['view' => $view]);

    aircraftPanel(Aircraft::factory()->create())
        ->assertSee(__('filament.extension_tab_error'))
        ->assertDontSee('TAB-PANEL-PARTIAL-OUTPUT');
})->with(['actabs::boom', 'actabs::missing']);

it('drops a tab whose metadata throws and survives a bad icon', function (): void {
    registerAircraftTab(['id' => 'acme.boom', 'label' => fn (): string => throw new RuntimeException('boom')]);
    registerAircraftTab(['icon' => 'no-such-icon']);

    aircraftPage(Aircraft::factory()->create())
        ->assertOk()
        ->assertSee('ZZ-WEAR-TAB')
        ->assertDontSee('acme.boom', false);

    registerAircraftTab(['visible' => fn (): bool => throw new RuntimeException('boom')]);
    aircraftPanel(Aircraft::factory()->create())->assertDontSee('TAB-PANEL-OK');
});
