<?php

declare(strict_types=1);

use App\Features\Inbox\Http\InboxController;
use App\Http\Controllers\AddonIconController;
use App\Http\Controllers\Admin\RouteForgeController;
use App\Http\Controllers\Auth\AdminLoginController;
use App\Http\Controllers\Auth\OAuthController;
use App\Http\Controllers\Auth\OidcBackChannelLogoutController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Frontend\AirportController;
use App\Http\Controllers\Frontend\CreditsController;
use App\Http\Controllers\Frontend\DashboardController;
use App\Http\Controllers\Frontend\DownloadController;
use App\Http\Controllers\Frontend\FeedController;
use App\Http\Controllers\Frontend\FlightController;
use App\Http\Controllers\Frontend\HomeController;
use App\Http\Controllers\Frontend\LanguageController;
use App\Http\Controllers\Frontend\LiveMapController;
use App\Http\Controllers\Frontend\NewsController;
use App\Http\Controllers\Frontend\PageController;
use App\Http\Controllers\Frontend\PirepController;
use App\Http\Controllers\Frontend\ProfileController;
use App\Http\Controllers\Frontend\SimBriefController;
use App\Http\Controllers\Frontend\TourController;
use App\Http\Controllers\Frontend\UserController;
use App\Http\Controllers\Frontend\WeatherController;
use App\Http\Controllers\ThemeAssetController;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\RefuseCrossSite;
use Illuminate\Auth\Events\Logout;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Laravel\Fortify\Http\Controllers\AuthenticatedSessionController;

Route::get('addon-icons/{addon}', AddonIconController::class)
    ->middleware(['web', 'auth'])
    ->name('addons.icon');

Route::get('theme-assets/{themeName}/{revision}/{asset}', ThemeAssetController::class)
    ->where('themeName', '[A-Za-z0-9][A-Za-z0-9._-]*')
    ->where('revision', '[a-f0-9]{64}')
    ->where('asset', 'theme\\.css|custom\\.css')
    ->name('theme-assets.show');

// Outside the auth group: public files are for guests too, the controller checks the rest.
Route::get('downloads/{id}', [DownloadController::class, 'show'])->name('frontend.downloads.download');

// Pre-8.0 uploads were served from /uploads; they now live on the public files disk under
// the same relative path, so hard-coded old links still resolve.
Route::get('uploads/{path}', fn (string $path): RedirectResponse => redirect()->away(
    Storage::disk(config('filesystems.public_files'))->url($path),
    301,
))->where('path', '.*')->name('uploads.legacy');

Route::group([
    'prefix'     => '',
    'as'         => 'frontend.',
    'middleware' => array_merge(
        config('phpvms.registration.email_verification', false) ? ['auth', 'verified'] : ['auth'],
        [HandleInertiaRequests::class]
    ),
], function (): void {
    Route::resource('dashboard', DashboardController::class);

    // Weather JSON endpoint for the <weather-widget> custom element (Task Group 5).
    // Session-authenticated (same 'auth' middleware as dashboard), returns JSON only.
    // Throttled to guard against accidental METAR storms from fast-refreshing clients.
    Route::get('api/weather/{icao}', [WeatherController::class, 'show'])
        ->name('weather.show')
        ->middleware('throttle:30,1');

    Route::get('inbox', [InboxController::class, 'index'])->name('inbox.index');
    Route::get('inbox/{id}', [InboxController::class, 'open'])->name('inbox.open');

    // VA-wide activity feed JSON endpoint.
    Route::get('api/activity', [FeedController::class, 'index'])->name('activity');

    Route::get('airports/{id}', [AirportController::class, 'show'])->name('airports.show');

    Route::get('downloads', [DownloadController::class, 'index'])->name('downloads.index');
    Route::post('downloads/{id}/purchase', [DownloadController::class, 'purchase'])->name('downloads.purchase');

    Route::get('flights/bids', [FlightController::class, 'bids'])->name('flights.bids');
    Route::get('flights/search', [FlightController::class, 'search'])->name('flights.search');
    Route::get('flights/{id}/dispatch', [FlightController::class, 'dispatchData'])->name('flights.dispatch');
    Route::get('flights/{id}/dispatch/subfleets/{subfleetId}/aircraft', [FlightController::class, 'dispatchAircraft'])->name('flights.dispatch.aircraft');
    Route::post('flights/{id}/bid', [FlightController::class, 'storeBid'])->name('flights.bid.store');
    Route::delete('flights/{id}/bid', [FlightController::class, 'destroyBid'])->name('flights.bid.destroy');
    Route::resource('flights', FlightController::class);

    Route::get('tours', [TourController::class, 'index'])->name('tours.index');
    Route::get('tours/{id}', [TourController::class, 'show'])->whereNumber('id')->name('tours.show');

    Route::get('pireps/fares', [PirepController::class, 'fares']);
    Route::post('pireps/{id}/submit', [PirepController::class, 'submit'])->name('pireps.submit');

    Route::resource('pireps', PirepController::class, [
        'except' => ['show'],
    ]);

    Route::get('profile/acars', [ProfileController::class, 'acars'])->name('profile.acars');
    Route::post('profile/regen_apikey', [ProfileController::class, 'regen_apikey'])->name('profile.regen_apikey');

    // API Connections: authorized OAuth apps + personal access tokens
    // Deprecated (seven only, removed with seven): opted-in themes are redirected to profile.index.
    Route::get('profile/connections', [ProfileController::class, 'connections'])->name('profile.connections');
    Route::post('profile/tokens', [ProfileController::class, 'store_token'])->name('profile.tokens.store');
    Route::delete('profile/tokens/{token_id}', [ProfileController::class, 'destroy_token'])->name('profile.tokens.destroy');
    Route::delete('profile/connections/{client_id}', [ProfileController::class, 'destroy_connection'])->name('profile.connections.destroy');

    // The profile's Security section: confirms the password (Fortify), then goes back to it.
    Route::get('profile/security', [ProfileController::class, 'security'])
        ->middleware('password.confirm')
        ->name('profile.security');

    Route::resource('profile', ProfileController::class);

    // Deprecated (seven only, removed with seven): simbrief.generate and
    // simbrief.briefing render seven views; opted-in themes are redirected to ofp.*.
    Route::get('simbrief/generate', [SimBriefController::class, 'generate'])->name('simbrief.generate');
    Route::get('ofp/planning', [SimBriefController::class, 'ofpPlanning'])->name('ofp.planning');
    Route::post('ofp/attempts/{staticId}/api-code', [SimBriefController::class, 'ofpApiCode'])->name('ofp.attempt.api-code');
    Route::post('ofp/attempts/{staticId}/poll', [SimBriefController::class, 'ofpPoll'])->name('ofp.attempt.poll');
    Route::get('ofp/briefings/{id}', [SimBriefController::class, 'ofpBriefing'])->name('ofp.briefing');
    Route::delete('ofp/briefings/{id}', [SimBriefController::class, 'ofpCancel'])->name('ofp.briefing.cancel');
    Route::post('ofp/briefings/{id}/regenerate', [SimBriefController::class, 'ofpRegenerate'])->name('ofp.briefing.regenerate');
    Route::post('ofp/briefings/{id}/edit-sync', [SimBriefController::class, 'ofpEditSync'])->name('ofp.briefing.edit-sync');
    Route::post('simbrief/apicode', [SimBriefController::class, 'api_code'])->name('simbrief.api_code');
    Route::get('simbrief/check_ofp', [SimBriefController::class, 'check_ofp'])->name('simbrief.check_ofp')->middleware('throttle:10,1');
    Route::get('simbrief/update_ofp', [SimBriefController::class, 'update_ofp'])->name('simbrief.update_ofp');
    Route::get('simbrief/{id}', [SimBriefController::class, 'briefing'])->name('simbrief.briefing');
    Route::get('simbrief/{id}/prefile', [SimBriefController::class, 'prefile'])->name('simbrief.prefile');
    Route::get('simbrief/{id}/cancel', [SimBriefController::class, 'cancel'])->name('simbrief.cancel');
    Route::get('simbrief/{id}/generate_new', [SimBriefController::class, 'generate_new'])->name('simbrief.generate_new');
});

Route::group([
    'prefix'     => '',
    'as'         => 'frontend.',
    'middleware' => [HandleInertiaRequests::class],
], function (): void {
    Route::get('/', [HomeController::class, 'index'])->name('home');
    Route::get('r/{id}', [PirepController::class, 'show'])->name('pirep.show.public');
    Route::get('pireps/{id}', [PirepController::class, 'show'])->name('pireps.show');

    Route::get('users/{id}', [ProfileController::class, 'show'])->name('users.show.public');
    Route::get('pilots/{id}', [ProfileController::class, 'show'])->name('pilots.show.public');

    Route::get('page/{slug}', [PageController::class, 'show'])->name('pages.show');
    Route::get('news/{news:slug}', [NewsController::class, 'show'])->name('news.show');
    Route::get('feed/{id}', [FeedController::class, 'show'])->whereNumber('id')->name('feed.show');

    Route::get('profile/{id}', [ProfileController::class, 'show'])->name('profile.show.public');

    Route::get('users', [UserController::class, 'index'])->name('users.index');
    Route::get('pilots', [UserController::class, 'index'])->name('pilots.index');

    Route::get('live', [LiveMapController::class, 'index'])->name('livemap.index');
    Route::permanentRedirect('livemap', '/live');

    Route::get('lang/{lang}', [LanguageController::class, 'switchLang'])->name('lang.switch');

    Route::get('credits', [CreditsController::class, 'index'])->name('credits');
});

Route::group([
    'prefix' => 'oauth',
    'as'     => 'oauth.',
], function (): void {
    Route::get('{provider}/redirect', [OAuthController::class, 'redirectToProvider'])->name('redirect');
    Route::get('{provider}/callback', [OAuthController::class, 'handleProviderCallback'])->name('callback');
    Route::post('{provider}/register', [OAuthController::class, 'beginRegistration'])->name('register');
    Route::post('{provider}/link', [OAuthController::class, 'beginExistingLink'])->name('link');
    Route::post('cancel', [RegisterController::class, 'cancelOAuthRegistration'])->name('cancel');
    Route::get('{provider}/link/complete', [OAuthController::class, 'completeExistingLink'])
        ->name('link.complete')
        ->middleware('auth');
    Route::delete('{provider}/unlink', [OAuthController::class, 'unlink'])->name('unlink')->middleware('auth');
});

Route::post('/oauth/{provider}/backchannel-logout', OidcBackChannelLogoutController::class)
    ->withoutMiddleware(PreventRequestForgery::class)
    ->middleware('throttle:60,1')
    ->name('oauth.backchannel-logout');

// Sign-in, sign-out and password confirmation come from Fortify (config/fortify.php);
// the links in the themes still sign out with a GET.
Route::get('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware(RefuseCrossSite::class)
    ->name(Logout::class);
Route::get('/admin/login', AdminLoginController::class)->name('admin.login');
Auth::routes(['verify' => true, 'login' => false, 'logout' => false, 'confirm' => false]);

/**
 * RouteForge admin API endpoints.
 *
 * Session-authenticated **RPC** endpoints — NOT a public REST API. They live
 * in routes/web.php (not routes/api.php) so the cookie session and CSRF
 * protection apply, are gated by `permission:edit:flight`, and have no
 * public consumers or versioned contract guarantee outside this codebase.
 *
 * The `/boot` endpoint is the SPA's bootstrap entry point — replaces the
 * legacy `window.routeforgeConfig` global and ships every piece of mount-time
 * state the React/Preact app needs in one round-trip. Bundles are NOT in the
 * boot envelope (paginated + searchable via `/bundles` instead).
 *
 * `/lint` and `/commit` carry an additional `throttle:60,1` (60 requests /
 * minute / user). The SPA's auto-lint effect debounces at 400ms, so normal
 * typing peaks well below the cap; the throttle exists to bound the
 * database load when a fast typist, stuck key, or buggy client fires lint
 * continuously. AbortController cancels in-flight requests client-side but
 * already-started server queries finish, so the throttle is the only
 * server-side backstop.
 */
Route::middleware(['web', 'auth', 'permission:edit:flight'])
    ->prefix('admin/route-forge/api')
    ->name('admin.routeforge.api.')
    ->group(function (): void {
        Route::get('boot', [RouteForgeController::class, 'boot'])->name('boot');
        Route::get('bundles', [RouteForgeController::class, 'bundles'])->name('bundles');
        Route::get('preview-airports', [RouteForgeController::class, 'previewAirports'])->name('preview-airports');
        Route::get('subfleets', [RouteForgeController::class, 'subfleets'])->name('subfleets');
        Route::get('airline-stats', [RouteForgeController::class, 'airlineStats'])->name('airline-stats');
        Route::post('lint', [RouteForgeController::class, 'lint'])
            ->middleware('throttle:60,1')
            ->name('lint');
        Route::post('commit', [RouteForgeController::class, 'commit'])
            ->middleware('throttle:60,1')
            ->name('commit');
    });

/*
 * Draft preview for page authors. Registered before the page fallback so it is
 * never mistaken for a claimable path; the permission is the one that gates
 * editing a page.
 */
Route::middleware(['web', 'auth', 'permission:edit:page', HandleInertiaRequests::class])
    ->get('admin/pages/{page}/preview', [PageController::class, 'preview'])
    ->name('frontend.pages.preview');

Route::get('/update', fn (): Redirector|RedirectResponse => redirect('/system/upgrade'));
// The page was /system/update before; keep old bookmarks and docs working.
Route::permanentRedirect('/system/update', '/system/upgrade');
// The installer's phpvms 7 address.
Route::redirect('/system/install', '/admin/install');

/*
 * Pages claim their own paths, so the last word on an unmatched URL belongs to
 * the page table rather than to a 404.
 *
 * A fallback and not a set of registered routes: `route:cache` snapshots routes
 * at build time and Octane boots the application once per worker, so a route
 * built from stored data would be stale the moment an admin added a page.
 * Laravel defers fallback matching until every real route has failed, which
 * gives the ordering guarantee for free -- an existing route always wins.
 *
 * When nothing claims the path this throws exactly what an unmatched request
 * threw before the fallback existed, so 404 behaviour is unchanged.
 *
 * Registered for every method rather than with `Route::fallback()`, which is
 * GET-only: the router would otherwise see the GET fallback for any other
 * method and answer an unknown URL with 405 instead of 404.
 */
Route::middleware([HandleInertiaRequests::class])
    ->name('frontend.')
    ->group(function (): void {
        Route::any('{fallbackPlaceholder}', [PageController::class, 'showByPath'])
            ->where('fallbackPlaceholder', '.*')
            ->fallback()
            ->name('pages.show.path');
    });
