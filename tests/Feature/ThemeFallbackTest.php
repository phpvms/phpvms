<?php

declare(strict_types=1);

use App\Http\Middleware\SetActiveTheme;
use App\Models\User;
use Igaster\LaravelTheme\Facades\Theme;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Facade;
use Modules\PhpvmsAirsideTheme\Providers\AirsideThemeServiceProvider;

/**
 * Themes::set() accepts an unknown name and builds a parentless Theme, so the
 * `extends` chain vanishes and every themed view 404s at the finder. The
 * middleware must land on a theme that exists instead.
 */
it('falls back to an installed theme when the configured one is unknown', function (): void {
    updateSetting('general.theme', 'does-not-exist');

    new SetActiveTheme()->handle(Request::create('/'), fn (): Response => new Response());

    expect(Theme::exists(Theme::get()))->toBeTrue();
});

it('serves a themed view under a theme that is missing from the cache', function (): void {
    // The fallback theme is airside, whose layout needs built Vite assets.
    $this->withoutVite();
    User::factory()->create();
    updateSetting('general.theme', 'does-not-exist');

    $this->followingRedirects()->get('/')->assertOk();
});

it('renders airside from a worker that boots with no boot cache', function (): void {
    // Boot a fresh app, as a cold worker would, pointed at a cache file that does not exist.
    $db = $this->app['db'];
    $missing = sys_get_temp_dir().'/no-boot-cache-'.uniqid('', true).'.php';
    $previous = [$_SERVER['ADDONS_BOOT_CACHE'] ?? null, $_ENV['ADDONS_BOOT_CACHE'] ?? null];
    $_SERVER['ADDONS_BOOT_CACHE'] = $_ENV['ADDONS_BOOT_CACHE'] = $missing;

    try {
        $app = require base_path('bootstrap/app.php');
        $app->make(Kernel::class)->bootstrap();
    } finally {
        [$_SERVER['ADDONS_BOOT_CACHE'], $_ENV['ADDONS_BOOT_CACHE']] = $previous;
    }

    // The test's database (in-memory, inside its transaction), so the page has its tables.
    $app->instance('db', $db);
    Model::setConnectionResolver($db);
    $this->app = $app;
    Facade::clearResolvedInstances();
    Facade::setFacadeApplication($app);

    $this->withoutVite();
    User::factory()->create();

    expect(file_exists($missing))->toBeFalse()
        ->and($app->getProvider(AirsideThemeServiceProvider::class))->not->toBeNull()
        ->and(Blade::getAnonymousComponentNamespaces())->toHaveKey('vms');

    $this->followingRedirects()->get('/')->assertOk();
    expect(Theme::get())->toBe('airside');
});
