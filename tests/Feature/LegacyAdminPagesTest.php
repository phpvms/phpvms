<?php

declare(strict_types=1);

use App\Features\Addons\Models\AddonBootCache;
use App\Features\Addons\Support\BootCache;
use App\Filament\Resources\Users\UserResource;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\ModuleService;
use Filament\Facades\Filament;
use Filament\Panel;
use Filament\PanelRegistry;
use Filament\Support\Facades\FilamentView;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;

final class LegacyProbeController
{
    public function __invoke(): string
    {
        return Blade::render("@extends('admin.app')");
    }
}

beforeEach(function (): void {
    $this->withoutVite();

    Route::middleware('web')->get('admin/legacy-probe', fn (): string => Blade::render(
        "@extends('admin.app') @section('title', 'Probe') @section('content') probe-content @endsection"
    ));
});

test('a 7.x admin route with only web refuses guests and pilots', function (): void {
    $this->get('/admin/legacy-probe')->assertRedirect();

    $this->actingAs(User::factory()->create())->get('/admin/legacy-probe')->assertForbidden();
});

test('a 7.x admin page on a route without any middleware is refused', function (): void {
    Route::get('legacy-bare', fn (): string => Blade::render("@extends('admin.app')"));

    $this->get('/legacy-bare')->assertForbidden();
});

test('a module-only user reaches that module panel path and no other admin page', function (): void {
    app(PanelRegistry::class)->register(Panel::make()->id('probemod')->path('admin/probemod'));
    Route::middleware('web')->get('admin/probemod/api', fn (): string => 'module-api');
    Route::middleware('web')->get('admin/probemodfoo', fn (): string => 'other-addon');

    Permission::firstOrCreate(['name' => 'access:probemod']);
    $user = User::factory()->create();
    $user->givePermissionTo('access:probemod');

    $this->get('/admin/probemod/api')->assertRedirect();
    $this->actingAs($user)->get('/admin/probemod/api')->assertOk();
    $this->actingAs($user)->get('/admin/probemodfoo')->assertForbidden();
    $this->actingAs($user)->get('/admin/legacy-probe')->assertForbidden();
});

test('a 7.x admin page applies the admin policies to limited staff', function (): void {
    // What the command palette sends back from the page: a Livewire request.
    Route::middleware('web')->get('admin/legacy-can', fn (): string => (UserResource::canViewAny() ? 'allowed' : 'denied')
        // The update must also render bare, like the page, or the command palette resets itself.
        .(Filament::hasNavigation() ? ' with-nav' : ' bare')
        .(FilamentView::hasSpaMode() ? ' spa' : ' no-spa'));

    Permission::firstOrCreate(['name' => 'view:dashboard']);
    $staff = User::factory()->create();
    $staff->givePermissionTo('view:dashboard');

    // The Livewire request goes first: a page render would already have switched Filament on.
    $this->actingAs($staff)->withHeader('X-Livewire', 'true')->get('/admin/legacy-can')->assertSee('denied bare no-spa');
    $this->actingAs($staff)->flushHeaders()->get('/admin/legacy-probe')->assertOk()->assertDontSee(url('/admin/users'));
});

test('the panel switcher lists a 7.x admin link once, and only for a user who may open it', function (): void {
    // ModuleService::addAdminLink is deprecated; calling it is the point.
    app(ModuleService::class)->addAdminLink('Probe link', '/admin/legacy-probe', 'pe-7s-nope');
    app(ModuleService::class)->addAdminLink('Probe link', '/admin/legacy-probe', 'pe-7s-nope');

    $admin = User::factory()->create();
    $admin->assignRole(Role::firstOrCreate(['name' => Role::superAdminName()]));

    $page = $this->actingAs($admin)->get('/admin/legacy-probe')
        ->assertOk()
        ->assertSee('probe-content')
        ->assertDontSee('fi-sidebar-nav', false);

    expect(substr_count($page->getContent(), '<strong>Probe link</strong>'))->toBe(1);
    $page->assertSee(__('filament.back_to_site'))->assertSee(__('filament-panels::layout.actions.logout.label'));

    // A page below no link still names the add-on that owns its controller.
    class_alias(LegacyProbeController::class, 'Modules\\Probe\\ProbeController');
    $cache = mock(BootCache::class);
    $cache->allows('enabled')->andReturns(collect([new AddonBootCache('Probe', null, 'module', 'vendor/probe', 'Modules\\Probe', [], '/probe', '/probe')]));
    app()->instance(BootCache::class, $cache);
    Route::middleware('web')->get('admin/owned', 'Modules\\Probe\\ProbeController');
    Route::middleware('web')->get('admin/ownedcheck', 'Modules\\Probe\\ProbeController');
    app(ModuleService::class)->addAdminLink('Owner link', '/admin/owned');

    expect($this->actingAs($admin)->get('/admin/ownedcheck')->getContent())
        ->toMatch('/fi-panel-select-label">Owner link</');

    app(PanelRegistry::class)->register(Panel::make()->id('probemod')->path('admin/probemod'));
    Permission::firstOrCreate(['name' => 'access:probemod']);
    $moduleUser = User::factory()->create();
    $moduleUser->givePermissionTo('access:probemod');

    app(ModuleService::class)->addAdminLink('Module link', '/admin/probemod/old');
    Route::middleware('web')->get('admin/probemod/old', fn (): string => Blade::render("@extends('admin.app')"));

    $this->actingAs($moduleUser)->get('/admin/probemod/old')
        ->assertOk()
        ->assertSee('<strong>Module link</strong>', false)
        ->assertDontSee('Probe link');
});

test('the panel switcher hides a 7.x link whose ability rule the user fails', function (): void {
    Route::middleware(['web', 'ability:admin,settings'])->get('admin/legacy-settings', fn (): string => 'settings');
    app(ModuleService::class)->addAdminLink('Settings link', '/admin/legacy-settings');
    app(ModuleService::class)->addAdminLink('Probe link', '/admin/legacy-probe');

    Permission::firstOrCreate(['name' => 'view:dashboard']);
    $staff = User::factory()->create();
    $staff->givePermissionTo('view:dashboard');

    $this->actingAs($staff)->get('/admin/legacy-probe')
        ->assertOk()
        ->assertSee('<strong>Probe link</strong>', false)
        ->assertDontSee('Settings link');
});
