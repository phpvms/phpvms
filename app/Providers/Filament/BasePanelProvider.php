<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use App\Filament\GlobalSearch\CommandPaletteSearchProvider;
use App\Filament\Plugins\ClearCachesPlugin;
use App\Filament\Plugins\LanguageSwitcherPlugin;
use App\Filament\Plugins\PanelSwitcherPlugin;
use App\Http\Middleware\AdminGate;
use App\Http\Middleware\SetupGate;
use App\Livewire\Filament\CommandPalette;
use App\Models\User;
use App\Support\Branding;
use Filafly\Icons\Phosphor\Enums\Phosphor;
use Filafly\Icons\Phosphor\PhosphorIcons;
use Filament\Enums\UserMenuPosition;
use Filament\Facades\Filament;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationItem;
use Filament\Notifications\Livewire\Notifications;
use Filament\Panel;
use Filament\PanelProvider as FilamentPanelProvider;
use Filament\Support\Enums\VerticalAlignment;
use Filament\Support\Enums\Width;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Blade;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Livewire\Livewire;

/**
 * Shared console chrome for every Filament panel — the main admin panel and
 * each module's own panel extend this and call {@see applyConsoleChrome()}
 * first, so the ops-console look (rail, topbar, hero band, theme picker,
 * UTC clock, icon set) is defined exactly once.
 *
 * Panel identity (id/path), colors, navigation groups, component discovery,
 * and any extra plugins stay in the concrete providers.
 */
abstract class BasePanelProvider extends FilamentPanelProvider
{
    /** Not a page: the entry opens the notifications slide-over. */
    public const string NOTIFICATIONS_URL = '#notifications';

    protected function applyConsoleChrome(Panel $panel): Panel
    {
        // No ->login(): guests sign in on the site's own login page (Fortify), which has
        // two-factor, passkeys and social sign-in. Filament's Authenticate middleware sends
        // them there with the panel URL as the intended page; /admin/login redirects too.

        // Bottom right, so a toast never covers the top bar or the page buttons. The
        // static is a constant, so it is safe to keep between Octane requests.
        Notifications::verticalAlignment(VerticalAlignment::End);

        return $panel
            ->middleware([
                // Before the session and auth: a fresh or 7.x database has no tables they read.
                // Also global; listed here so Livewire replays it for a snapshot's panel page.
                SetupGate::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
                // After Authenticate, so the user is known; it redirects to admin-panel pages.
                AdminGate::class,
            ])
            ->sidebarCollapsibleOnDesktop()
            ->sidebarWidth('14.75rem')
            // 76px collapsed — the console rail width, wide enough for the
            // module label the theme draws under each icon.
            ->collapsedSidebarWidth('4.75rem')
            // Rail-foot avatar, not a topbar dropdown — the console rail is
            // the one persistent chrome element, so account access lives
            // there instead of in the bar that scrolls out of memory.
            ->userMenu(position: UserMenuPosition::Sidebar)
            // Full-bleed workspace; without this, pages fall to Filament's
            // 7xl default and render max-width-centred.
            ->maxContentWidth(Width::Full)
            ->plugins([
                // Swaps Filament's own chrome icons — the ~159 aliases behind
                // the sidebar toggle, modal close, dropdown carets, pagination
                // arrows and so on — from its bundled Heroicons to Phosphor.
                // Without this, only the aliases named explicitly below change
                // and the rest of the panel stays Heroicon.
                // style('light') rather than the ->light() sugar: that one only
                // exists through IconSet::__call(), so static analysis can't see it.
                PhosphorIcons::make()->style('light'),
                PanelSwitcherPlugin::make(),
                ClearCachesPlugin::make(),
                LanguageSwitcherPlugin::make(),
            ])
            ->bootUsing(function (): void {
                activity()->enableLogging();
            })
            ->brandLogo(fn (): Factory|View => view('filament.shared.brand'))
            ->brandLogoHeight('3rem')
            // No ->font() here: the typeface is owned by the theme stylesheet
            // (resources/css/filament/admin/theme.css), which both loads Inter
            // and sets --font-sans.
            ->brandName(fn (): string => app(Branding::class)->name())
            ->favicon(fn (): string => app(Branding::class)->favicon())
            // Resolves the sidebar's collapse state from localStorage before the
            // rail paints, so it does not blink out while Alpine boots. Must stay
            // ahead of the clock: it wants to run as early inside the <aside> as
            // possible.
            ->renderHook(
                PanelsRenderHook::SIDEBAR_START,
                fn (): string => view('filament.shared.sidebar-state')->render(),
            )
            // UTC clock, pinned to the head of the module rail.
            ->renderHook(
                PanelsRenderHook::SIDEBAR_START,
                fn (): string => view('filament.shared.rail-clock')->render(),
            )
            // Way back out to the pilot-facing site. NAV_END is the last thing
            // inside the <nav>, so it lands at the foot of the rail directly
            // above the user menu — Filament has no hook inside the footer.
            ->renderHook(
                PanelsRenderHook::SIDEBAR_NAV_END,
                fn (): string => view('filament.shared.back-to-site')->render(),
            )
            // Workspace navigator: the active module's items as topbar tabs,
            // so moving inside a module never needs the rail. The brand lives
            // in the sidebar's top band (PanelSwitcherPlugin), so this is the
            // first thing in the bar.
            ->renderHook(
                PanelsRenderHook::TOPBAR_LOGO_AFTER,
                fn (): string => view('filament.shared.workspace-nav')->render(),
            )
            // Inject vite this way - it might not exist when this is registered
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): string => Blade::render("@vite('resources/js/apps/admin/app.js')"),
            )
            // Theme picker: brand colour, appearance, density — lands in the
            // topbar tools cluster right before the search box.
            ->renderHook(
                PanelsRenderHook::GLOBAL_SEARCH_BEFORE,
                fn (): string => view('filament.plugins.theme-picker')->render(),
            )
            // Command palette (cmd/ctrl+K). Filament's own topbar field is
            // hidden by theme.css; the palette reads the provider below.
            ->globalSearch(CommandPaletteSearchProvider::class)
            ->renderHook(
                PanelsRenderHook::GLOBAL_SEARCH_BEFORE,
                fn (): string => view('filament.shared.command-palette-trigger')->render(),
            )
            ->renderHook(
                PanelsRenderHook::BODY_END,
                // Blade::render() writes its template into storage/framework/views, which view:clear can delete mid-request.
                fn (): string => Filament::auth()->check() ? Livewire::mount(CommandPalette::class) : '',
            )
            ->unsavedChangesAlerts()
            ->spa(hasPrefetching: config('phpvms.use_prefetching_in_admin', false))
            // Else wire:navigate takes the click on the "Notifications" entry.
            ->spaUrlExceptions([self::NOTIFICATIONS_URL])
            ->errorNotifications()
            ->registerErrorNotification(
                title: fn (): string => __('common.server_error_title'),
                body: fn (): string => __('common.server_error_body'),
                statusCode: 500,
            )
            ->databaseNotifications()
            ->lazyLoadedDatabaseNotifications(false)
            // Opens the same slide-over as the bell; theme.css hides the bell
            // while the sidebar with this entry is on screen.
            ->navigationItems([
                NavigationItem::make('notifications')
                    ->label(fn (): string => __('filament.notifications_nav'))
                    ->icon(Phosphor::BellLight)
                    ->url(self::NOTIFICATIONS_URL)
                    // After a Dashboard with Filament's default -2 (add-on panels too).
                    ->sort(-1)
                    ->badge(fn (): ?string => $this->unreadNotificationsBadge())
                    ->extraAttributes([
                        'class'              => 'fi-nav-notifications',
                        'x-on:click.prevent' => "\$dispatch('open-modal', { id: 'database-notifications' })",
                    ]),
            ])
            ->viteTheme('resources/css/filament/admin/theme.css');
    }

    private function unreadNotificationsBadge(): ?string
    {
        $user = Filament::auth()->user();

        if (!$user instanceof User) {
            return null;
        }

        // The slide-over's own query: only the notifications Filament can show.
        $count = $user->unreadNotifications()->where('data->format', 'filament')->count();

        return $count > 0 ? (string) $count : null;
    }
}
