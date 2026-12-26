<?php

namespace App\Http\Middleware;

use App\Http\Data\AirlineIdentityData;
use App\Http\Data\PilotChromeData;
use App\Models\User;
use App\Services\MapConfigService;
use App\Services\NavigationService;
use App\Services\Theme\ActiveThemeService;
use App\Support\Branding;
use App\Support\Extensions\Facades\Extensions;
use App\Support\FlashMessages;
use Igaster\LaravelTheme\Facades\Theme;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Inertia\Middleware;
use Override;
use Symfony\Component\HttpFoundation\Response;

/**
 * Inertia request handler for SPA themes.
 *
 * Extends the base Inertia middleware to provide the SHARED-PROPS layer every
 * SPA page receives without each controller having to supply it: the
 * authenticated user, app identity, and one-shot flash messages. Page-specific
 * data still comes from each page's Presenter DTO (via response()->themed()).
 *
 * Applied to the frontend route group. On Blade-theme responses (no
 * Inertia::render) the shared props are simply never serialized — harmless.
 */
class HandleInertiaRequests extends Middleware
{
    public function __construct(
        private readonly ActiveThemeService $themes,
        private readonly MapConfigService $mapConfig,
        private readonly NavigationService $navigation,
    ) {}

    /**
     * The Inertia root template: the active theme's `root_view` (theme.json),
     * else the core `app` view.
     */
    #[Override]
    public function rootView(Request $request): string
    {
        return (string) theme_setting('root_view', 'app');
    }

    /**
     * Asset version — busts the client cache when the active theme's build
     * changes so Inertia forces a hard reload on a stale bundle.
     */
    #[Override]
    public function version(Request $request): ?string
    {
        $themeName = Theme::get() ?: (string) config('themes.default');
        $manifestName = theme_setting('manifest');
        $manifest = $manifestName ? public_path(Theme::current()->assetPath.'/build/'.$manifestName) : null;
        $manifestVersion = $manifest !== null && is_file($manifest) ? (string) filemtime($manifest) : parent::version($request);
        $themeVersion = $this->themes->revision($themeName)?->revision;

        return hash('sha256', ($manifestVersion ?? '').'|'.($themeVersion ?? ''));
    }

    #[Override]
    public function onVersionChange(Request $request, Response $response): Response
    {
        // The shared props already took the messages; the full reload has to show them.
        FlashMessages::restore($request);

        return parent::onVersionChange($request, $response);
    }

    /**
     * Props shared with every SPA page.
     *
     * @return array<string, mixed>
     */
    #[Override]
    public function share(Request $request): array
    {
        /** @var User|null $user */
        $user = $request->user();
        $themeName = Theme::get() ?: (string) config('themes.default');

        return [
            ...parent::share($request),

            'appName' => app(Branding::class)->name(),

            'theme' => $this->themes->revision($themeName)?->document,

            // i18n for the SPA — laravel-vue-i18n consumes this. The current
            // locale (resolved by SetActiveLanguage) plus a flat "group.key" =>
            // value map of the SPA-relevant translation groups, read from the
            // SAME resources/lang/*.php files Blade uses (single source of
            // truth). trans() already falls back to the fallback locale for
            // missing keys, so the map is fully resolved for the active locale.
            'i18n' => [
                'locale'   => app()->getLocale(),
                'messages' => $this->spaMessages(),
            ],

            // The extension surface: this request's page slot entries
            // (the `vue` fills of the render hooks the controller dispatched).
            // Lazy, so it is read after the controller has filled the slots.
            'extensions' => fn (): array => Extensions::toArray(),

            'auth' => [
                'user' => $user ? [
                    'id'       => $user->id,
                    'name'     => $user->name,
                    'avatar'   => $user->resolveAvatarUrl(),
                    'ident'    => $user->ident,
                    'callsign' => $user->callsign,
                    'airline'  => AirlineIdentityData::fromModel($user->airline)?->toArray(),
                ] : null,
            ],

            'pilotChrome' => fn (): ?PilotChromeData => $user ? PilotChromeData::fromUser($user) : null,

            // Basemap + overlay config for every SPA map surface. One
            // resolver shared with the admin live-map Blade component
            // (design.md D7) — lazy because resolving it queries enabled
            // map_layers rows, and not every SPA page renders a map.
            'map' => $this->mapConfig->resolve(...),

            // The site menu, ordered and nested, filtered for this viewer.
            // Lazily evaluated so a partial reload that does not ask for it
            // costs nothing. `PageLinksComposer` still feeds the legacy Blade
            // theme from the pages table and is untouched by this.
            'navigation' => fn (): array => $this->navigation->menu($user !== null),

            // One-shot flash messages, lazily evaluated so they only read the
            // session when a response is actually built.
            //
            // Two sources: a plain session('success'/'error'), and the
            // laracasts/flash notifier the frontend controllers use.
            'flash' => [
                'success' => fn (): ?string => $request->session()->get('success')
                    ?? FlashMessages::first($request, 'success'),
                'error' => fn (): ?string => $request->session()->get('error')
                    ?? FlashMessages::first($request, 'danger'),

                // Passport returns a personal access token's plaintext exactly
                // once, at issue time (ProfileController::store_token flashes
                // it), so the API connections drawer has one chance to show it.
                'plainTextToken' => fn (): ?string => $request->session()->get('plain_text_token'),
            ],
        ];
    }

    /**
     * Translation groups the SPA needs, curated so the shared payload stays
     * small (no installer/filament/email strings the SPA never renders). Add a
     * group here as the SPA grows into it.
     */
    private const array SPA_LANG_GROUPS = [
        'common', 'dashboard', 'flights', 'pireps', 'profile',
        'widgets', 'activities', 'errors', 'validation', 'auth', 'ui',
    ];

    /**
     * Build the flat "group.key" => value message map laravel-vue-i18n expects,
     * for the active locale only.
     *
     * @return array<string, string>
     */
    private function spaMessages(): array
    {
        $messages = [];

        foreach (self::SPA_LANG_GROUPS as $group) {
            $lines = trans($group);

            if (!is_array($lines)) {
                continue; // group file missing → skip
            }

            foreach (Arr::dot($lines) as $key => $value) {
                if (is_string($value)) {
                    $messages[$group.'.'.$key] = $value;
                }
            }
        }

        return $messages;
    }
}
