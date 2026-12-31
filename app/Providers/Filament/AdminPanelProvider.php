<?php

namespace App\Providers\Filament;

use App\Contracts\Addons\AddonServiceProvider;
use App\Enums\NavigationGroup as EnumsNavigationGroup;
use App\Features\ActivityFeed\Filament\Pages\FeedListeners;
use App\Features\Addons\Support\BootCache;
use App\Features\Comments\Filament\Resources\PirepUserComments\PirepUserCommentResource;
use App\Filament\Backups\Backups;
use App\Filament\Pages\Dashboard;
use App\Filament\Setup\CreateFirstUser;
use App\Filament\Setup\SetupAirline;
use App\Filament\Setup\WebInstaller;
use App\Filament\Support\BuiltAlpineComponent;
use App\Support\Branding;
use Filafly\Icons\Phosphor\Enums\Phosphor;
use Filament\Actions\Action;
use Filament\Enums\UserMenuPosition;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\Support\Assets\Css;
use Filament\Support\Assets\Js;
use Filament\Support\Facades\FilamentAsset;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\Facades\Route;
use ShuvroRoy\FilamentSpatieLaravelBackup\FilamentSpatieLaravelBackupPlugin;

class AdminPanelProvider extends BasePanelProvider
{
    public function panel(Panel $panel): Panel
    {
        $panel = $this->applyConsoleChrome($panel)
            ->default()
            // Outside authMiddleware: there is no user while the site is fresh. SimplePage has no route helper.
            ->routes(function (): void {
                Route::get('/install', WebInstaller::class)->name('install');
                Route::get('/first-user', CreateFirstUser::class)->name('first-user');
            })
            ->authenticatedRoutes(function (): void {
                Route::get('/setup', SetupAirline::class)->name('setup');
            })
            ->id('admin')
            // Old add-on pages show no navigation, so the user menu moves from the rail to the topbar.
            ->navigation(fn (): bool => !request()->attributes->has('legacy_admin_page'))
            ->userMenu(position: fn (): UserMenuPosition => request()->attributes->has('legacy_admin_page')
                ? UserMenuPosition::Topbar
                : UserMenuPosition::Sidebar)
            // The sidebar holds the way back to the pilot site; old pages have no sidebar.
            ->userMenuItems([
                Action::make('backToSite')
                    ->label(fn (): string => __('filament.back_to_site'))
                    ->icon(Phosphor::ArrowLeftLight)
                    ->url(fn (): string => route('frontend.dashboard.index'))
                    ->visible(fn (): bool => request()->attributes->has('legacy_admin_page')),
            ])
            // The topbar's tools persist across wire:navigate, so leaving an old page must be a full load.
            ->spa(
                fn (): bool => !request()->attributes->has('legacy_admin_page'),
                hasPrefetching: config('phpvms.use_prefetching_in_admin', false),
            )
            ->path('admin')
            // Every banner gets a trail, plain pages included: Filament builds
            // it from the page's navigation group ("Settings › Theme").
            ->breadcrumbs(hasNavigationHierarchy: true)
            ->renderHook(
                PanelsRenderHook::CONTENT_START,
                fn (): string => view('filament.shared.schedule-paused')->render(),
            )
            ->renderHook(
                PanelsRenderHook::CONTENT_START,
                fn (): string => view('filament.dashboard.partials.registrations-off')->render(),
                scopes: Dashboard::class,
            )
            ->colors(fn (): array => [
                'primary' => app(Branding::class)->brandPalette(),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->resources([PirepUserCommentResource::class])
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->discoverClusters(in: app_path('Filament/Clusters'), for: 'App\\Filament\\Clusters')
            ->pages([FeedListeners::class])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            // Icons turn the collapsed desktop sidebar into a module rail:
            // Filament renders the group icon instead of its items, and opens
            // the items in a dropdown beside it. That is the console's rail
            // plus its flyout menu, with no custom markup.
            // The module rail, in order. Dashboard stays ungrouped so it sits
            // on the rail as its own item rather than inside a module.
            // Keyed by enum case name: NavigationManager matches an item's group
            // against the registered array key first, and only falls back to
            // comparing translated labels. Bare (numerically-indexed) entries hit
            // that fallback and stop matching under any locale whose label differs
            // from the case name, which silently drops the icon.
            ->navigationGroups([
                EnumsNavigationGroup::Operations->name => NavigationGroup::make()
                    ->label(fn (): string => EnumsNavigationGroup::Operations->getLabel())
                    ->icon(Phosphor::AirTrafficControlLight),
                EnumsNavigationGroup::Planning->name => NavigationGroup::make()
                    ->label(fn (): string => EnumsNavigationGroup::Planning->getLabel())
                    ->icon(Phosphor::ChartBarHorizontalLight),
                EnumsNavigationGroup::Fleet->name => NavigationGroup::make()
                    ->label(fn (): string => EnumsNavigationGroup::Fleet->getLabel())
                    ->icon(Phosphor::StackSimpleLight),
                EnumsNavigationGroup::Pilots->name => NavigationGroup::make()
                    ->label(fn (): string => EnumsNavigationGroup::Pilots->getLabel())
                    ->icon(Phosphor::UsersLight),
                EnumsNavigationGroup::Reports->name => NavigationGroup::make()
                    ->label(fn (): string => EnumsNavigationGroup::Reports->getLabel())
                    ->icon(Phosphor::ChartPieSliceLight),
                EnumsNavigationGroup::Finance->name => NavigationGroup::make()
                    ->label(fn (): string => EnumsNavigationGroup::Finance->getLabel())
                    ->icon(Phosphor::MoneyLight),
                EnumsNavigationGroup::Content->name => NavigationGroup::make()
                    ->label(fn (): string => EnumsNavigationGroup::Content->getLabel())
                    ->icon(Phosphor::ArticleLight),
                EnumsNavigationGroup::Config->name => NavigationGroup::make()
                    ->label(fn (): string => EnumsNavigationGroup::Config->getLabel())
                    ->icon(Phosphor::GearLight),
                EnumsNavigationGroup::AddOns->name => NavigationGroup::make()
                    ->label(fn (): string => EnumsNavigationGroup::AddOns->getLabel())
                    ->icon(Phosphor::PuzzlePieceLight),
                EnumsNavigationGroup::System->name => NavigationGroup::make()
                    ->label(fn (): string => EnumsNavigationGroup::System->getLabel())
                    ->icon(Phosphor::TerminalLight),
            ])
            ->navigationItems([
                // Labels should be in a closure to allow for translation

                NavigationItem::make()
                    ->visible(fn (): bool => auth()->user()?->can('view-logs') ?? false)
                    ->group(EnumsNavigationGroup::System)
                    ->sort(3)
                    ->icon(Phosphor::FileTextLight)
                    ->label(fn (): string => __('common.view_logs'))
                    ->url(config('log-viewer.route_path')),
            ])
            // Base plugins (panel switcher, caches, language) come from
            // applyConsoleChrome(); plugins() is additive.
            // Managed hosts run backups themselves, so the page is not registered.
            ->plugins(config('phpvms.managed') ? [] : [
                FilamentSpatieLaravelBackupPlugin::make()
                    ->usingPage(Backups::class),
            ]);

        return $this->discoverModuleComponents($panel);
    }

    /**
     * Discover Filament pages/resources/widgets contributed by each enabled
     * module into the main admin panel.
     *
     * A module's PSR-4 root (`{module}/app`, namespace e.g. `Modules\Foo`) is
     * read from the boot cache — the same DB-free source `AddonAutoLoader` uses,
     * which is already registered before panel boot — so its
     * `app/Filament/{Pages,Resources,Widgets}` directories map to
     * `Modules\Foo\Filament\{Pages,Resources,Widgets}`. Disabled modules are
     * absent from `enabled()` and contribute nothing. Discovery is additive and
     * baked into `filament:cache-components` like the core paths above.
     *
     * Modules that ship their OWN Filament panel (they declare a `*PanelProvider`
     * in their manifest, or their addon provider overrides
     * `registerAdminFilamentPanel()` — e.g. ACARS, VACentral) are skipped: that provider
     * already discovers the same `app/Filament/*` directories into its own
     * gated sub-panel, so contributing them to the main panel too would
     * duplicate the nav and, worse, bypass the sub-panel's `access:{moduleKey}`
     * gate. Main-panel contribution is therefore reserved for modules without a
     * panel of their own (the addon manager).
     */
    private function discoverModuleComponents(Panel $panel): Panel
    {
        foreach (app(BootCache::class)->enabled() as $entry) {
            $namespace = rtrim($entry->namespace, '\\');
            $base = rtrim($entry->autoloadPath, '/');
            if ($namespace === '') {
                continue;
            }

            if ($base === '') {
                continue;
            }

            $shipsOwnPanel = collect($entry->providers)
                ->contains(fn (string $provider): bool => str_ends_with($provider, 'PanelProvider')
                    || AddonServiceProvider::declaresAdminPanel($provider));

            if ($shipsOwnPanel) {
                continue;
            }

            $filament = $base.'/Filament';

            if (is_dir($filament.'/Resources')) {
                $panel->discoverResources(in: $filament.'/Resources', for: $namespace.'\\Filament\\Resources');
            }

            if (is_dir($filament.'/Pages')) {
                $panel->discoverPages(in: $filament.'/Pages', for: $namespace.'\\Filament\\Pages');
            }

            if (is_dir($filament.'/Widgets')) {
                $panel->discoverWidgets(in: $filament.'/Widgets', for: $namespace.'\\Filament\\Widgets');
            }
        }

        return $panel;
    }

    public function boot(): void
    {
        // AlpineComponent assets are esbuild-built standalone files in
        // resources/js/dist/admin/components/ (see bin/build.js) and are
        // referenced via FilamentAsset::getAlpineComponentSrc() in blade.
        // These files do not go through Vite, so registering them at boot
        // is safe: no manifest lookup, no console crash on fresh checkout.
        // BuiltAlpineComponent lets filament:assets run before they are built.
        FilamentAsset::register([
            Js::make(
                'phpvms-dashboard-grid',
                resource_path('js/apps/admin/dashboard/grid.js'),
            ),
            BuiltAlpineComponent::make(
                'pirep-performance-chart',
                resource_path('js/dist/admin/components/pirep-performance-chart.js'),
            ),
            BuiltAlpineComponent::make(
                'pirep-landing-analysis',
                resource_path('js/dist/admin/components/pirep-landing-analysis.js'),
            ),
            BuiltAlpineComponent::make(
                'infinite-select',
                resource_path('js/dist/admin/components/infinite-select.js'),
            ),
            Css::make(
                'infinite-select',
                resource_path('css/filament/admin/infinite-select.css'),
            ),
        ]);
    }
}
