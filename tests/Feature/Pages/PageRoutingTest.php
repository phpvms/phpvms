<?php

declare(strict_types=1);

use App\Enums\PageType;
use App\Http\Middleware\InstalledCheck;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\User;
use App\Services\PageService;
use Database\Seeders\RolesPermissionsSeeder;

require_once __DIR__.'/PageSectionTestSupport.php';
use Igaster\LaravelTheme\Facades\Theme;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;

/**
 * `InstalledCheck` answers every request with the "not set up" page while
 * the user table is empty, so a site has to have someone in it before any of
 * this is reachable at all.
 */
function anInstalledSite(): User
{
    return User::factory()->create();
}

it('serves the stock home page when nothing claims the root', function (): void {
    anInstalledSite();

    $this->get('/')->assertOk()->assertViewIs('home');
});

it('serves a page that claims the root', function (): void {
    anInstalledSite();
    Page::factory()->published()->claiming('/')->create(['name' => 'Welcome Aboard']);

    $this->get('/')->assertOk()->assertViewIs('pages.index');
});

it('lets the not-set-up page win over a page claiming the root', function (): void {
    $this->withMiddleware(InstalledCheck::class);
    Page::factory()->published()->claiming('/')->create();

    // No users at all: the site is not set up, and that outranks any content.
    $this->get('/')->assertStatus(503)->assertHeaderMissing('Location');
});

it('falls through to the stock home page when the root page is not public', function (): void {
    anInstalledSite();
    Page::factory()->published()->private()->claiming('/')->create();

    // Throwing here would lock anonymous visitors out of the site root.
    $this->get('/')->assertOk()->assertViewIs('home');
});

it('serves the root page to a member when it is not public', function (): void {
    $user = anInstalledSite();
    Page::factory()->published()->private()->claiming('/')->create();

    $this->actingAs($user)->get('/')->assertOk()->assertViewIs('pages.index');
});

it('resolves a claimed path', function (): void {
    anInstalledSite();
    Page::factory()->published()->claiming('/about')->create();

    $this->get('/about')->assertOk()->assertViewIs('pages.index');
});

it('404s a path no page claims', function (): void {
    anInstalledSite();

    $this->get('/nothing-here')->assertNotFound();
});

it('404s a claimed path once the page is unpublished', function (): void {
    anInstalledSite();
    $page = Page::factory()->published()->claiming('/about')->create();

    $this->get('/about')->assertOk();

    app(PageService::class)->unpublish($page);

    $this->get('/about')->assertNotFound();
});

it('refuses a second page on a path another page holds, draft or published', function (): void {
    Page::factory()->claiming('/one')->create(['name' => 'First']);

    expect(fn () => Page::factory()->claiming('/one')->create(['name' => 'Second']))
        ->toThrow(UniqueConstraintViolationException::class);
});

// `HasSlug` rewrites `slug` from `name` on every save, so the slug has to be
// read back off the model rather than asserted as a literal.
it('keeps serving the legacy page/{slug} URL', function (): void {
    anInstalledSite();
    $page = Page::factory()->published()->create(['name' => 'Legacy Page']);

    expect($page->slug)->toBe('legacy-page');

    $this->get('/page/'.$page->slug)->assertOk()->assertViewIs('pages.index');
});

it('404s a disabled page by direct URL', function (): void {
    anInstalledSite();

    // The bug this change closes: `enabled` was never checked on the show route.
    $page = Page::factory()->published()->disabled()->create(['name' => 'Switched Off']);

    $this->get('/page/'.$page->slug)->assertNotFound();

    // Proves the 404 came from `enabled` and not from an unresolvable slug.
    $page->forceFill(['enabled' => true])->save();
    $this->get('/page/'.$page->slug)->assertOk();
});

it('404s an unpublished page by its legacy URL', function (): void {
    anInstalledSite();
    $page = Page::factory()->create(['name' => 'Never Published']);

    $this->get('/page/'.$page->slug)->assertNotFound();

    // Same guard: publishing it makes the very same URL resolve.
    app(PageService::class)->publish($page);
    $this->get('/page/'.$page->slug)->assertOk();
});

it('denies a guest a non-public page and allows any member', function (): void {
    anInstalledSite();
    $page = Page::factory()->published()->private()->create(['name' => 'Members Only']);

    // Unchanged behaviour: bootstrap/app.php turns a web 403 into a redirect
    // to login rather than rendering an error page.
    $this->get('/page/'.$page->slug)->assertRedirect('login');

    $this->actingAs(User::factory()->create())
        ->get('/page/'.$page->slug)
        ->assertOk();
});

it('leaves an unmatched API URL to the API stack', function (): void {
    anInstalledSite();

    $this->getJson('/api/no-such-endpoint')->assertNotFound();
});

it('lets a real route beat a page that claims the same path', function (): void {
    anInstalledSite();

    // Saving is blocked by validation, but a row that got there another way must
    // still not shadow a registered route.
    Page::factory()->published()->create([
        'path' => '/live',
        'body' => 'CLAIMED-BY-A-PAGE',
    ]);

    $this->get('/live')->assertOk()->assertDontSee('CLAIMED-BY-A-PAGE');
});

it('registers both fallbacks as serialisable controller routes', function (): void {
    // A closure route makes `route:cache` fail outright, and caching routes is
    // not optional in production.
    //
    // Asserted per route rather than by running `route:cache`: phpunit.xml:56
    // points APP_ROUTES_CACHE at a path that deliberately does not exist so
    // tests never cache routes, and routes/web.php:185 already carries a
    // pre-existing closure route (`/update`) that a whole-table assertion would
    // trip over for reasons that have nothing to do with pages.
    $fallbacks = collect(Route::getRoutes()->getRoutes())
        ->filter(fn (RoutingRoute $route): bool => $route->isFallback);

    expect($fallbacks)->toHaveCount(2);

    foreach ($fallbacks as $route) {
        expect($route->getAction('uses'))->toBeString();
    }
});

it('resolves a page added after the router booted', function (): void {
    anInstalledSite();

    // Stands in for a long-lived Octane worker: the router is already built and
    // is not rebuilt for this page. Resolution has to happen per request.
    $this->get('/late-arrival')->assertNotFound();

    Page::factory()->published()->claiming('/late-arrival')->create();

    $this->get('/late-arrival')->assertOk()->assertViewIs('pages.index');
});

it('still answers 405 for a wrong method on a real route', function (): void {
    anInstalledSite();

    // A catch-all fallback is matched before Laravel's alternate-verb check, so
    // without an explicit check the fallback swallows every method mismatch in
    // the application and turns 405 into 404. `oauth.cancel` is POST-only.
    $this->get(route('oauth.cancel'))->assertMethodNotAllowed();
});

it('reports the alternate verbs a post-only route accepts', function (): void {
    // Asserted directly rather than over HTTP: almost every path under /api is
    // also matched by an `{id}` pattern with a GET, so a GET there is answered
    // by a real route and never reaches the fallback at all. This is the input
    // the middleware acts on, for both the web and api groups.
    $methods = app(PageService::class)
        ->alternateMethodsFor(Request::create('/api/users/simbrief_username', 'DELETE'));

    expect($methods)->toContain('POST')
        ->and($methods)->not->toContain('DELETE');
});

it('reports no alternate verbs for a path nothing answers', function (): void {
    expect(app(PageService::class)->alternateMethodsFor(Request::create('/nothing-here', 'GET')))
        ->toBe([]);
});

it('404s a published page once it is switched to a link, and frees its path', function (): void {
    anInstalledSite();
    $page = Page::factory()->published()->claiming('/about')->create();

    $this->get('/about')->assertOk();

    $page->forceFill(['type' => PageType::LINK, 'link' => 'https://example.test'])->save();

    $this->get('/about')->assertNotFound();
    expect($page->refresh()->path)->toBeNull();

    $other = Page::factory()->published()->claiming('/about')->create(['name' => 'Other']);
    expect(app(PageService::class)->pathIsAvailable('/about', $other))->toBeTrue()
        ->and(app(PageService::class)->resolve('/about')->is($other))->toBeTrue();
});

it('drops a query string or fragment from a claimed path', function (): void {
    expect(Page::normalisePath('/about?ref=x'))->toBe('/about')
        ->and(Page::normalisePath('about/#team'))->toBe('/about')
        ->and(Page::normalisePath('/?utm=1'))->toBe('/')
        ->and(Page::normalisePath('?ref=x'))->toBe('/');

    anInstalledSite();
    $page = Page::factory()->published()->claiming('/about?ref=x')->create();

    $this->get('/about')->assertOk();
    expect($page->refresh()->path)->toBe('/about');
});

it('answers 404 for any method on a URL nothing claims', function (): void {
    anInstalledSite();

    // The fallbacks take every method. A GET-only fallback made the router
    // answer these with 405.
    $this->post('/nothing-here')->assertNotFound();
    $this->postJson('/api/no-such-endpoint')->assertNotFound();
    $this->deleteJson('/api/no-such-endpoint')->assertNotFound();
});

it('serves a page only to a read', function (): void {
    anInstalledSite();
    Page::factory()->published()->claiming('/about')->create();

    $this->get('/about')->assertOk();
    $this->post('/about')->assertNotFound();
});

it('treats a path under /api as taken', function (): void {
    // The API fallback owns the prefix, so a page there could never be reached.
    expect(app(PageService::class)->pathIsAvailable('/api/docs'))->toBeFalse();
});

it('treats a path that only a POST route answers as taken', function (): void {
    $path = (string) parse_url(route('oauth.cancel'), PHP_URL_PATH);

    expect(app(PageService::class)->pathIsReserved($path))->toBeTrue();
});

// ─── Authored homepage ────────────────────────────────────────────────────────

/**
 * @param  array<string, mixed>                                              $options
 * @return array{type: string, enabled: bool, options: array<string, mixed>}
 */
function homeSectionInstance(string $type, array $options, bool $enabled = true): array
{
    return [
        'type'    => $type,
        'enabled' => $enabled,
        'options' => $options,
    ];
}

function useHomeTheme(string $theme): void
{
    updateSetting('general.theme', $theme);
    Theme::set($theme);
}

it('serves a section-based root in the airside landing shell', function (): void {
    $this->withoutVite();
    anInstalledSite();
    useHomeTheme('airside');

    $page = Page::factory()->published()->claiming('/')->create([
        'name' => 'Welcome',
        'body' => null,
    ]);

    createPageSectionRows($page, [
        homeSectionInstance('core.rich-text', ['html' => '<p>HOME-SECTION-TEXT</p>']),
    ], PageSection::STAGE_PUBLISHED);

    $this->get('/')
        ->assertOk()
        // The landing shell: its body class, not the ordinary page layout's.
        ->assertSee('class="vms-landing', false)
        ->assertSee('HOME-SECTION-TEXT');
});

it('keeps the ordinary page view for a body-only root', function (): void {
    $this->withoutVite();
    anInstalledSite();
    useHomeTheme('airside');

    Page::factory()->published()->claiming('/')->create([
        'name' => 'Body Home',
        'body' => 'BODY-ONLY-HOME',
    ]);

    $this->get('/')
        ->assertOk()
        ->assertSee('class="vms-shell', false)
        ->assertSee('BODY-ONLY-HOME');
});

it('previews an authored root draft in the landing shell', function (): void {
    $this->withoutVite();
    $this->seed(RolesPermissionsSeeder::class);
    useHomeTheme('airside');

    $page = Page::factory()->published()->claiming('/')->create([
        'body'       => null,
        'draft_body' => null,
    ]);

    createPageSectionRows($page, [
        homeSectionInstance('core.rich-text', ['html' => '<p>LIVE-HOME-TEXT</p>']),
    ], PageSection::STAGE_PUBLISHED);

    createPageSectionRows($page, [
        homeSectionInstance('core.rich-text', ['html' => '<p>DRAFT-HOME-TEXT</p>']),
    ], PageSection::STAGE_DRAFT);

    $this->actingAs(createAdminUser())
        ->get(route('frontend.pages.preview', ['page' => $page->id]))
        ->assertOk()
        ->assertSee('class="vms-landing', false)
        ->assertSee('DRAFT-HOME-TEXT')
        ->assertDontSee('LIVE-HOME-TEXT');

    auth()->logout();

    $this->get('/')->assertOk()->assertSee('LIVE-HOME-TEXT')->assertDontSee('DRAFT-HOME-TEXT');
});

it('renders a section-based root on Seven with its own layout', function (): void {
    anInstalledSite();
    useHomeTheme('seven');

    $page = Page::factory()->published()->claiming('/')->create([
        'name' => 'Seven Home',
        'body' => null,
    ]);

    createPageSectionRows($page, [
        homeSectionInstance('core.rich-text', ['html' => '<p>SEVEN-HOME-TEXT</p>']),
    ], PageSection::STAGE_PUBLISHED);

    $this->get('/')
        ->assertOk()
        // Seven ships no landing shell, so the section document renders inside
        // the ordinary page layout (no airside landing body class).
        ->assertDontSee('class="vms-landing', false)
        ->assertSee('SEVEN-HOME-TEXT');
});

it('falls through to stock Home for a private section-based root', function (): void {
    $this->withoutVite();
    $user = anInstalledSite();
    useHomeTheme('airside');

    $page = Page::factory()->published()->private()->claiming('/')->create([
        'body' => null,
    ]);

    createPageSectionRows($page, [
        homeSectionInstance('core.rich-text', ['html' => '<p>MEMBERS-HOME-TEXT</p>']),
    ], PageSection::STAGE_PUBLISHED);

    $this->get('/')->assertOk()->assertViewIs('home')->assertDontSee('MEMBERS-HOME-TEXT');

    $this->actingAs($user)->get('/')->assertOk()->assertSee('class="vms-landing', false)->assertSee('MEMBERS-HOME-TEXT');
});
