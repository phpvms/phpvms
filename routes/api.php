<?php

declare(strict_types=1);

use App\Http\Controllers\Api\AcarsController;
use App\Http\Controllers\Api\AirlineController;
use App\Http\Controllers\Api\AirportController;
use App\Http\Controllers\Api\AssetController;
use App\Http\Controllers\Api\FallbackController;
use App\Http\Controllers\Api\FleetController;
use App\Http\Controllers\Api\FlightController;
use App\Http\Controllers\Api\MaintenanceController;
use App\Http\Controllers\Api\MapController;
use App\Http\Controllers\Api\NewsController;
use App\Http\Controllers\Api\PilotRoutesController;
use App\Http\Controllers\Api\PirepController;
use App\Http\Controllers\Api\StatusController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;

Route::get('/', [StatusController::class, 'status']);

Route::get('acars', [AcarsController::class, 'live_flights']);
Route::get('acars/geojson', [AcarsController::class, 'pireps_geojson']);

// Public and unauthenticated, deliberately: the live index genuinely
// matches the `acars` routes above (design.md D10).
Route::get('map/live', [MapController::class, 'live']);

// NOT fully public, despite living outside the `scope:` group below: cookie
// + session middleware boots so `Auth::check()` inside MapController::pirep()
// reflects an admin-panel or pilot browser login. Anonymous callers are
// still let through, but only for a PIREP on the live map — MapController
// enforces that, not this route. See design.md D10, "Auth posture —
// corrected 2026-09-01 after review".
//
// Deliberately NOT the app's `web` middleware *alias* — bootstrap/app.php's
// appendToGroup('web', ...) also puts InstalledCheck, SetActiveTheme, and
// SetActiveLanguage on it. The latter two skip `api/*` paths; InstalledCheck
// doesn't, so it answered this JSON route with an HTML 503 page whenever
// `User::count()` was 0 or the database was down — wrong for a route that
// must always answer with 401/404 JSON, never an HTML page. What's listed below is the exact
// framework middleware the `web` alias itself is built from, nothing
// app-specific.
Route::middleware([
    EncryptCookies::class,
    AddQueuedCookiesToResponse::class,
    StartSession::class,
    AuthenticateSession::class,
])->get('map/pirep/{pirep_id}', [MapController::class, 'pirep']);

Route::get('airports/hubs', [AirportController::class, 'index_hubs']);
Route::get('airports/search', [AirportController::class, 'search']);

// Public, but the comments are for the pilot and staff, so a key or token still has to identify them
Route::get('pireps/{pirep_id}', [PirepController::class, 'get'])->middleware('api.auth.optional');
Route::get('pireps/{pirep_id}/acars/geojson', [AcarsController::class, 'acars_geojson'])->middleware('api.auth.optional');

// Public, like the pilot profile that draws it.
Route::get('pilots/{id}/routes', PilotRoutesController::class)->whereNumber('id')->name('api.pilots.routes');

Route::get('cron/{id}', [MaintenanceController::class, 'cron'])->name('api.maintenance.cron');

// Public: guests see published public news; valid API credentials (legacy key
// or passport token) also see published private news.
Route::get('news', [NewsController::class, 'index'])->middleware('api.auth.optional');
Route::get('status', [StatusController::class, 'status']);
Route::get('version', [StatusController::class, 'status']);

/*
 * These need to be authenticated with a user's API key
 */
Route::group(['middleware' => ['api.auth']], function (): void {
    // Each route enforces a scope via the `scope` middleware. Legacy api_key
    // clients hold the wildcard scope and bypass these checks (see
    // App\Http\Middleware\CheckApiScope); Passport tokens must hold the listed
    // scope. Read scopes end in `:read`, write/ACARS scopes end in `:write`.

    // Versioned, unlike the routes around it: this is the first of the new
    // asset endpoints, and they carry a contract the ACARS client codes
    // against, so they take a version segment now rather than a rename later.
    //
    // Any asset, not only the private ones. Whether an asset is served here is
    // this route's authorization and not a property of the row: one on a disk
    // that declares a URL is simply also fetchable at that address, and the
    // ones with no URL of their own are reachable no other way. See
    // AssetController.
    Route::get('v1/assets/{asset}', AssetController::class)
        ->middleware('scope:assets:read')
        ->name('api.assets.show');

    Route::get('airlines', [AirlineController::class, 'index'])->middleware('scope:airlines:read');
    Route::get('airlines/{id}', [AirlineController::class, 'get'])->middleware('scope:airlines:read');

    Route::get('airports', [AirportController::class, 'index'])->middleware('scope:airports:read');
    Route::get('airports/{airport}', [AirportController::class, 'get'])->middleware('scope:airports:read');
    Route::get('airports/{id}/lookup', [AirportController::class, 'lookup'])->middleware('scope:airports:read');
    Route::get('airports/{id}/distance/{to}', [AirportController::class, 'distance'])->middleware('scope:airports:read');

    Route::get('fleet', [FleetController::class, 'index'])->middleware('scope:fleet:read');
    Route::get('fleet/aircraft/{id}', [FleetController::class, 'get_aircraft'])->middleware('scope:fleet:read');

    Route::get('subfleet', [FleetController::class, 'index'])->middleware('scope:fleet:read');
    Route::get('subfleet/aircraft/{id}', [FleetController::class, 'get_aircraft'])->middleware('scope:fleet:read');

    Route::get('flights', [FlightController::class, 'index'])->middleware('scope:flights:read');
    Route::get('flights/search', [FlightController::class, 'search'])->middleware('scope:flights:read');
    Route::get('flights/{id}', [FlightController::class, 'get'])->middleware('scope:flights:read');
    Route::get('flights/{id}/briefing', [FlightController::class, 'briefing'])->middleware('scope:flights:read')->name('api.flights.briefing');
    Route::get('flights/{id}/route', [FlightController::class, 'route'])->middleware('scope:flights:read');
    Route::get('flights/{id}/aircraft', [FlightController::class, 'aircraft'])->middleware('scope:flights:read');

    Route::get('pireps', [UserController::class, 'pireps'])->middleware('scope:pireps:read');
    Route::put('pireps/{pirep_id}', [PirepController::class, 'update'])->middleware('scope:pireps:write');

    /*
     * ACARS
     */
    Route::post('pireps/prefile', [PirepController::class, 'prefile'])->middleware('scope:pireps:write');
    Route::post('pireps/{pirep_id}', [PirepController::class, 'update'])->middleware('scope:pireps:write');
    Route::patch('pireps/{pirep_id}', [PirepController::class, 'update'])->middleware('scope:pireps:write');
    Route::put('pireps/{pirep_id}/update', [PirepController::class, 'update'])->middleware('scope:pireps:write');
    Route::post('pireps/{pirep_id}/update', [PirepController::class, 'update'])->middleware('scope:pireps:write');
    Route::post('pireps/{pirep_id}/file', [PirepController::class, 'file'])->middleware('scope:pireps:write');
    Route::post('pireps/{pirep_id}/comments', [PirepController::class, 'comments_post'])->middleware('scope:pireps:write');
    Route::put('pireps/{pirep_id}/cancel', [PirepController::class, 'cancel'])->middleware('scope:pireps:write');
    Route::delete('pireps/{pirep_id}/cancel', [PirepController::class, 'cancel'])->middleware('scope:pireps:write');

    Route::get('pireps/{pirep_id}/fields', [PirepController::class, 'fields_get'])->middleware('scope:pireps:read');
    Route::post('pireps/{pirep_id}/fields', [PirepController::class, 'fields_post'])->middleware('scope:pireps:write');

    Route::get('pireps/{pirep_id}/finances', [PirepController::class, 'finances_get'])->middleware('scope:pireps:read');
    Route::post('pireps/{pirep_id}/finances/recalculate', [PirepController::class, 'finances_recalculate'])->middleware('scope:pireps:write');

    Route::get('pireps/{pirep_id}/route', [PirepController::class, 'route_get'])->middleware('scope:pireps:read');
    Route::post('pireps/{pirep_id}/route', [PirepController::class, 'route_post'])->middleware('scope:pireps:write');
    Route::delete('pireps/{pirep_id}/route', [PirepController::class, 'route_delete'])->middleware('scope:pireps:write');

    Route::get('pireps/{pirep_id}/comments', [PirepController::class, 'comments_get'])->middleware('scope:pireps:read');

    Route::get('pireps/{pirep_id}/acars/position', [AcarsController::class, 'acars_get'])->middleware('scope:pireps:read');
    Route::post('pireps/{pirep_id}/acars/position', [AcarsController::class, 'acars_store'])->middleware('scope:pireps:write');
    Route::post('pireps/{pirep_id}/acars/positions', [AcarsController::class, 'acars_store'])->middleware('scope:pireps:write');

    Route::post('pireps/{pirep_id}/acars/events', [AcarsController::class, 'acars_events'])->middleware('scope:pireps:write');
    Route::post('pireps/{pirep_id}/acars/logs', [AcarsController::class, 'acars_logs'])->middleware('scope:pireps:write');

    // Route::get('settings', [SettingsController::class, 'index']);

    // This is the info of the user whose token is in use
    Route::get('user', [UserController::class, 'index'])->middleware('scope:user:read');
    Route::get('user/fleet', [UserController::class, 'fleet'])->middleware('scope:user:read');
    Route::get('user/pireps', [UserController::class, 'pireps'])->middleware('scope:user:read');

    Route::get('bids', [UserController::class, 'bids'])->middleware('scope:user:read');
    Route::get('bids/{id}', [UserController::class, 'get_bid'])->middleware('scope:user:read');
    Route::get('user/bids/{id}', [UserController::class, 'get_bid'])->middleware('scope:user:read');

    Route::get('user/bids', [UserController::class, 'bids'])->middleware('scope:user:read');
    Route::put('user/bids', [UserController::class, 'bids'])->middleware('scope:bids:write');
    Route::post('user/bids', [UserController::class, 'bids'])->middleware('scope:bids:write');
    Route::delete('user/bids', [UserController::class, 'bids'])->middleware('scope:bids:write');

    Route::get('users/me', [UserController::class, 'index'])->middleware('scope:user:read');
    Route::get('users/{id}', [UserController::class, 'get'])->middleware('scope:user:read');
    Route::get('users/{id}/fleet', [UserController::class, 'fleet'])->middleware('scope:user:read');
    Route::get('users/{id}/pireps', [UserController::class, 'pireps'])->middleware('scope:user:read');

    Route::get('users/{id}/bids', [UserController::class, 'bids'])->middleware('scope:user:read');
    Route::put('users/{id}/bids', [UserController::class, 'bids'])->middleware('scope:bids:write');
    Route::post('users/{id}/bids', [UserController::class, 'bids'])->middleware('scope:bids:write');

    Route::post('users/simbrief_username', [UserController::class, 'simbrief_username'])->middleware('scope:settings:write')->name('api.users.simbrief_username');
});

/*
 * The page fallback in routes/web.php is global, so without this an unmatched
 * `/api/...` URL would be handled by the web middleware group -- session, theme
 * and installer checks included -- and answered with an HTML 404 instead of the
 * API's own. Claiming the prefix here keeps API misses inside the API stack.
 *
 * A page cannot claim a path under `/api` anyway: `PageService::pathIsReserved()`
 * asks the router, and the router now answers for everything below this prefix.
 *
 * Every method, not `Route::fallback()`'s GET only, so a POST to an unknown API
 * URL is a 404 and not a 405.
 */
Route::any('{fallbackPlaceholder}', FallbackController::class)
    ->where('fallbackPlaceholder', '.*')
    ->fallback();
