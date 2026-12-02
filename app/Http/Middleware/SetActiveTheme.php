<?php

namespace App\Http\Middleware;

use App\Contracts\Middleware;
use App\Features\Addons\Support\BootCache;
use Closure;
use Exception;
use Igaster\LaravelTheme\Facades\Theme;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Read the current theme from the addon boot cache, or from the settings (set
 * in admin) when the cache holds none, and set it.
 *
 * SPA themes (theme.json: kind = "spa") are handled transparently: after
 * Theme::set() the active theme's kind is readable via theme_kind(), which
 * the Response::themed() macro uses to branch between Inertia and Blade.
 * No per-request state is written here — reading theme_kind() anywhere in
 * the same request is Octane-safe because this middleware always resets the
 * Theme singleton before the controller runs.
 */
class SetActiveTheme implements Middleware
{
    public const string PREVIEW_PARAM = 'preview_theme';

    private static array $skip = [
        'admin',
        'admin/*',
        'api',
        'api/*',
        'importer',
        'importer/*',
        'install',
        'install/*',
        'update',
        'update/*',
    ];

    /**
     * Handle the request
     *
     *
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        $this->setTheme($request);

        return $next($request);
    }

    /**
     * Set the theme for the current middleware.
     *
     * Octane keeps the application booted across requests, so the underlying
     * igaster/laravel-theme singleton retains whatever theme the previous
     * request set. Skipped paths (admin/api/install) must therefore reset
     * to the configured default explicitly — early-returning would let a
     * prior frontend request's theme leak into the next admin/api response.
     *
     * When the resolved theme declares kind = "spa" in its theme.json, the
     * Theme singleton after this method returns carries that metadata in
     * $theme->settings. Callers use theme_kind() / theme_setting() to read
     * it; the SPA render path is engaged by Response::themed() (not here).
     */
    public function setTheme(Request $request): void
    {
        try {
            $theme = app(BootCache::class)->theme() ?? setting('general.theme', config('themes.default'));
        } catch (Exception $exception) {
            Log::error($exception->getMessage());
            $theme = config('themes.default');
        }

        if (empty($theme)) {
            $theme = config('themes.default');
        }

        $theme = $this->previewTheme($request) ?? $theme;

        if ($request->is(self::$skip)) {
            // Skipped paths don't pick a per-request theme but still need a
            // deterministic baseline under Octane (see method PHPDoc).
            // SPA theming is never applied to admin/api/importer/install/update.
            Theme::set($this->registeredTheme(config('themes.default')));

            return;
        }

        Theme::set($this->registeredTheme($theme));
    }

    /**
     * Theme requested for a one-request preview via `?preview_theme=`, used by
     * the admin's Content > Theme page to frame the site under the theme being
     * chosen before it is saved. Only honoured for a user with admin access and
     * only for an installed theme, so the parameter cannot be used by a visitor
     * to force a theme or to probe for ones that exist.
     */
    private function previewTheme(Request $request): ?string
    {
        $theme = $request->query(self::PREVIEW_PARAM);

        if (!is_string($theme) || $theme === '') {
            return null;
        }

        if (!$request->user()?->hasAdminAccess()) {
            return null;
        }

        return Theme::exists($theme) ? $theme : null;
    }

    /**
     * Resolve a theme name to one that is actually registered.
     *
     * Themes::set() does not fail on an unknown name — it builds a parentless
     * Theme, so the `extends` chain silently disappears and every themed view
     * 404s at the finder with "View [...] not found". That is reachable in
     * practice because the theme cache (bootstrap/cache/themes.php) is only
     * rebuilt when the file is missing: an install that gains a theme after
     * the cache was written never sees it.
     *
     * So rebuild the cache once — that alone fixes the stale-cache case — and
     * fall back to a theme that exists rather than serving a 500.
     */
    private function registeredTheme(string $theme): string
    {
        if (Theme::exists($theme)) {
            return $theme;
        }

        Theme::rebuildCache();
        Theme::scanThemes();

        if (Theme::exists($theme)) {
            return $theme;
        }

        // The configured default first: a theme addon that was removed or
        // disabled out of band should land on the stock theme, not whichever
        // theme happens to be listed first. all() is a list of Theme objects,
        // not a name-keyed map.
        $default = (string) config('themes.default');
        $fallback = $default !== '' && Theme::exists($default) ? $default : (Theme::all()[0]->name ?? null);

        Log::warning(sprintf(
            'Theme "%s" is not installed; falling back to "%s".',
            $theme,
            $fallback ?? 'none',
        ));

        return $fallback ?? $theme;
    }
}
