<?php

declare(strict_types=1);

namespace App\Filament\Plugins;

use App\Features\Addons\Models\AddonBootCache;
use App\Features\Addons\Support\AddonIcon;
use App\Features\Addons\Support\BootCache;
use App\Features\LegacyAdmin\RequireAdminAccess;
use App\Models\User;
use App\Support\Branding;
use App\Support\LegacyAbility;
use App\Support\LegacyModuleLinks;
use Filament\Contracts\Plugin;
use Filament\Facades\Filament;
use Filament\Panel;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Modules\AddonManager\Filament\Pages\Addons;
use Throwable;

/**
 * Renders the static brand in the 44px band at the top of the sidebar, and a
 * select-style panel switcher in the topbar, just ahead of the search box.
 *
 * Registered on the main admin panel and on every module panel (via the base
 * module panel-provider contract), it lists the main panel plus each module
 * panel the current user may access, so the user can switch context and return.
 *
 * The `system` panel is excluded — it is an internal phpVMS panel, not a
 * context a user navigates to from the switcher.
 *
 * Stateless and Octane-safe: no mutable instance state; the panel list is
 * resolved per request from the Filament registry.
 */
final class PanelSwitcherPlugin implements Plugin
{
    public static function make(): self
    {
        return new self();
    }

    public function getId(): string
    {
        return 'panel-switcher';
    }

    public function register(Panel $panel): void
    {
        $panel->renderHook(
            PanelsRenderHook::SIDEBAR_START,
            fn (): View => view('filament.plugins.panel-brand', [
                'current'   => Filament::getCurrentOrDefaultPanel(),
                'brandName' => app(Branding::class)->name(),
                'brandMark' => $this->brandMark(),
            ]),
        );

        // An old add-on page has no rail, so its brand block leads the topbar instead.
        $panel->renderHook(
            PanelsRenderHook::TOPBAR_LOGO_AFTER,
            fn (): ?View => request()->attributes->has('legacy_admin_page') ? view('filament.plugins.panel-brand', [
                'current'   => Filament::getCurrentOrDefaultPanel(),
                'brandName' => app(Branding::class)->name(),
                'brandMark' => $this->brandMark(),
                'panelName' => collect($this->addonLinks())->firstWhere('current', true)['title'] ?? null,
            ]) : null,
        );

        // theme.css orders it ahead of the search trigger in the tools cluster.
        $panel->renderHook(
            PanelsRenderHook::GLOBAL_SEARCH_BEFORE,
            fn (): View => $this->renderSwitcher(),
        );
    }

    public function boot(Panel $panel): void
    {
        //
    }

    /**
     * Build the switcher view with the panels the current user can access.
     */
    private function renderSwitcher(): View
    {
        $user = auth()->user();
        $current = Filament::getCurrentOrDefaultPanel();

        $panels = [];

        foreach (Filament::getPanels() as $panel) {
            if ($panel->getId() === 'system') {
                continue;
            }

            // Only show panels the user is permitted to access; mirrors the
            // gate Filament itself applies via User::canAccessPanel().
            if ($user !== null && !$user->canAccessPanel($panel)) {
                continue;
            }

            $panels[] = $panel;
        }

        // The admin panel always leads the menu; the rest keep registry order.
        usort($panels, static fn (Panel $a, Panel $b): int => ($b->getId() === 'admin') <=> ($a->getId() === 'admin'));

        return view('filament.plugins.panel-switcher', [
            'panels'     => $panels,
            'current'    => $current,
            'brandMark'  => $this->brandMark(),
            'addonsUrl'  => $this->addonsUrl(),
            'panelIcons' => $this->panelIcons($panels),
            'addonLinks' => $this->addonLinks(),
        ]);
    }

    /**
     * The 7.x add-on admin links the user may open. The one holding the current
     * old page (the deepest match) is marked current; a page below no link marks
     * the first link of the add-on that owns its controller.
     *
     * @return list<array{title: string, url: string, path: string, icon: ?string, current: bool}>
     */
    private function addonLinks(): array
    {
        $user = auth()->user();

        if (!$user instanceof User) {
            return [];
        }

        $onOldPage = request()->attributes->has('legacy_admin_page');
        $pageAddon = $onOldPage ? $this->addonOf(request()->route()) : null;
        $links = [];
        $below = null;
        $owned = null;

        foreach (app(LegacyModuleLinks::class)->getAdminLinks() as $link) {
            $url = url($link['url']);
            $path = trim((string) Str::of($url)->chopStart(url(''))->before('?')->before('#'), '/');

            if (!RequireAdminAccess::allows($path, $user)) {
                continue;
            }

            // matches() rather than match(): match() would rebind the current route's parameters.
            $target = Request::create('/'.$path);
            $route = collect(Route::getRoutes()->get('GET'))->first(fn (RoutingRoute $route): bool => !$route->isFallback && $route->matches($target));

            if ($route !== null && !$this->passesAbility($route, $user)) {
                continue;
            }

            $addon = $this->addonOf($route);

            if ($onOldPage
                && Str::is([$path, $path.'/*'], request()->path())
                && ($below === null || strlen($path) > strlen($links[$below]['path']))) {
                $below = count($links);
            }

            if ($owned === null && $pageAddon instanceof AddonBootCache && $addon?->path === $pageAddon->path) {
                $owned = count($links);
            }

            $links[] = [
                'title'   => $link['title'],
                'url'     => $url,
                'path'    => $path,
                'icon'    => $addon instanceof AddonBootCache ? AddonIcon::url($addon->name, $addon->path, $addon->icon) : null,
                'current' => false,
            ];
        }

        $current = $below ?? $owned;

        if ($current !== null) {
            $links[$current]['current'] = true;
        }

        return $links;
    }

    /**
     * The 7.x `ability:` rules on the link's route. The route itself still enforces every other check.
     */
    private function passesAbility(RoutingRoute $route, User $user): bool
    {
        foreach ($route->middleware() as $middleware) {
            if (str_starts_with($middleware, 'ability:')) {
                [$roles, $permissions] = array_pad(explode(',', Str::after($middleware, ':'), 2), 2, '');

                if (!LegacyAbility::check($user, $roles, $permissions)) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * The add-on whose namespace holds the route's controller. A closure has none.
     */
    private function addonOf(?RoutingRoute $route): ?AddonBootCache
    {
        $class = $route?->getControllerClass();

        if ($class === null) {
            return null;
        }

        return app(BootCache::class)->enabled()
            ->first(fn (AddonBootCache $entry): bool => str_starts_with($class, rtrim($entry->namespace, '\\').'\\'));
    }

    /**
     * 64px is the switcher/table icon derivative. Null when the airline has
     * uploaded nothing, so the blades keep the built-in mark and an
     * unconfigured install looks exactly as it did.
     */
    private function brandMark(): ?string
    {
        return app(Branding::class)->hasLogo()
            ? app(Branding::class)->logo(64)
            : null;
    }

    /**
     * The manifest icon URL of each addon panel, keyed by panel id. An addon's
     * panel id is its manifest alias, else its lowercased folder name. Read
     * from the boot cache, so it costs no query.
     *
     * @param  list<Panel>           $panels
     * @return array<string, string>
     */
    private function panelIcons(array $panels): array
    {
        $ids = array_map(static fn (Panel $panel): string => $panel->getId(), $panels);
        $icons = [];

        foreach (app(BootCache::class)->enabled() as $entry) {
            $id = $entry->alias !== null && $entry->alias !== '' ? $entry->alias : strtolower(basename($entry->path));

            if (!in_array($id, $ids, true)) {
                continue;
            }

            $url = AddonIcon::url($entry->name, $entry->path, $entry->icon);

            if ($url !== null) {
                $icons[$id] = $url;
            }
        }

        return $icons;
    }

    /**
     * URL of the addon manager page, or null when the module isn't
     * installed or the current user can't access it.
     */
    private function addonsUrl(): ?string
    {
        try {
            if (!class_exists(Addons::class) || !Addons::canAccess()) {
                return null;
            }

            return Addons::getUrl();
        } catch (Throwable) {
            return null;
        }
    }
}
