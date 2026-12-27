<?php

declare(strict_types=1);

use App\Features\Addons\Services\AddonDiscoveryService;
use App\Features\Addons\Support\BootCache;
use App\Features\Setup\Steps\Optimize;
use App\Features\Setup\Support\StepContext;
use App\Models\Addon;
use App\Models\Flight;
use App\Models\Role;
use App\Models\User;
use App\Services\KvpService;
use App\Settings\GeneralSettings;
use App\Support\PublicPath;
use Filament\Notifications\DatabaseNotification;
use Illuminate\Container\Container;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadEnvironmentVariables;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Notification;
use Livewire\Component;
use Livewire\ComponentHookRegistry;
use Livewire\Livewire;

class RunsOptimizeStep extends Component
{
    public function optimize(): void
    {
        new Optimize()->run(new StepContext(false, function (): void {}, function (): void {}));
    }

    public function render(): string
    {
        return '<div></div>';
    }
}

beforeEach(function (): void {
    $this->tmp = sys_get_temp_dir().'/from7-'.uniqid();
    File::ensureDirectoryExists($this->tmp.'/addons');
    Config::set('addons.paths.root', $this->tmp.'/addons');
});

afterEach(function (): void {
    app(BootCache::class)->delete();
    File::deleteDirectory($this->tmp);
});

function from7Files(string $dir, array $files): void
{
    foreach ($files as $path => $content) {
        File::ensureDirectoryExists(dirname($dir.'/'.$path));
        File::put($dir.'/'.$path, $content);
    }
}

it("fills a split web root with the new public files and keeps the owner's own", function (): void {
    $container = $this->app;
    from7Files($this->tmp.'/phpvms', ['public/build/manifest.json' => '{}', 'public/css/a.css' => 'new', 'public/.htaccess' => 'release', 'public/index.php' => 'release']);
    File::ensureDirectoryExists($this->tmp.'/phpvms/storage/framework');
    from7Files($this->tmp.'/public_html', ['css/a.css' => 'old', '.htaccess' => 'mine', 'index.php' => 'mine', 'own.txt' => 'mine']);

    try {
        $web = new Application($this->tmp.'/phpvms');
        $web->usePublicPath($this->tmp.'/public_html');
        PublicPath::sync($web);

        // Cron knows nothing of index.php, but the web request left a note.
        $cron = new Application($this->tmp.'/phpvms');
        PublicPath::apply($cron);
        $cron['events']->dispatch('bootstrapped: '.LoadEnvironmentVariables::class, [$cron]);
    } finally {
        Application::setInstance($container);
    }

    expect(File::get($this->tmp.'/public_html/css/a.css'))->toBe('new')
        ->and(File::get($this->tmp.'/public_html/.htaccess'))->toBe('mine')
        ->and($this->tmp.'/public_html/own.txt')->toBeFile()
        ->and($cron->publicPath())->toBe($this->tmp.'/public_html');
});

it('gives a second app in a web request the same web root', function (): void {
    $container = $this->app;
    File::ensureDirectoryExists($this->tmp.'/phpvms/storage/framework');
    from7Files($this->tmp.'/phpvms', ['public/build/manifest.json' => '{}']);

    try {
        $web = new Application($this->tmp.'/phpvms');
        $web->usePublicPath($this->tmp.'/public_html');
        PublicPath::sync($web);

        // config:cache does this inside a browser setup run.
        $_SERVER['APP_RUNNING_IN_CONSOLE'] = $_ENV['APP_RUNNING_IN_CONSOLE'] = 'false';
        $second = new Application($this->tmp.'/phpvms');
        PublicPath::apply($second);
    } finally {
        unset($_SERVER['APP_RUNNING_IN_CONSOLE'], $_ENV['APP_RUNNING_IN_CONSOLE']);
        Application::setInstance($container);
    }

    expect($second->publicPath())->toBe($this->tmp.'/public_html');
});

it('replaces the index.php of a split web root and keeps a copy of the old one', function (): void {
    $container = $this->app;
    from7Files($this->tmp.'/phpvms', ['bootstrap/app.php' => '', 'public/index.php' => 'release']);
    File::ensureDirectoryExists($this->tmp.'/phpvms/storage/framework');
    from7Files($this->tmp.'/public_html', ['index.php' => 'mine']);

    try {
        $web = new Application($this->tmp.'/phpvms');
        $web->usePublicPath($this->tmp.'/public_html');
        PublicPath::sync($web);
    } finally {
        Application::setInstance($container);
    }

    expect(File::get($this->tmp.'/public_html/index.php'))->toBe('release')
        ->and(File::get($this->tmp.'/phpvms/storage/app/web-root-backups/index.php.'.md5('mine')))->toBe('mine');
});

it('leaves the index.php of a web root alone when phpvms is in a folder with another name', function (): void {
    $container = $this->app;
    from7Files($this->tmp.'/myapp', ['bootstrap/app.php' => '', 'public/index.php' => 'release']);
    File::ensureDirectoryExists($this->tmp.'/myapp/storage/framework');
    from7Files($this->tmp.'/public_html', ['index.php' => 'mine']);

    try {
        $web = new Application($this->tmp.'/myapp');
        $web->usePublicPath($this->tmp.'/public_html');
        PublicPath::sync($web);
    } finally {
        Application::setInstance($container);
    }

    expect(File::get($this->tmp.'/public_html/index.php'))->toBe('mine');
});

it('does not repeat a failed copy to the web root on every request', function (): void {
    $container = $this->app;
    from7Files($this->tmp.'/phpvms', ['public/css/a.css' => 'new']);
    File::ensureDirectoryExists($this->tmp.'/phpvms/storage/framework');
    // A file where the folder must go: the copy cannot succeed.
    from7Files($this->tmp.'/public_html', ['css' => '']);

    try {
        $web = new Application($this->tmp.'/phpvms');
        $web->usePublicPath($this->tmp.'/public_html');

        expect(fn () => PublicPath::sync($web, 300))->toThrow(RuntimeException::class);
        PublicPath::sync($web, 300);

        // Later, and for the setup step, it tries again.
        $this->travel(6)->minutes();
        expect(fn () => PublicPath::sync($web))->toThrow(RuntimeException::class);
    } finally {
        Application::setInstance($container);
    }
});

it('keeps a Livewire page working after the optimize step', function (): void {
    $app = app();
    $previous = [$_SERVER['APP_CONFIG_CACHE'] ?? null, $_ENV['APP_CONFIG_CACHE'] ?? null];
    $_SERVER['APP_CONFIG_CACHE'] = $_ENV['APP_CONFIG_CACHE'] = $this->tmp.'/config.php';

    Artisan::swap(new readonly class($app, $this->tmp)
    {
        public function __construct(private Application $app, private string $tmp) {}

        public function call(string $command): int
        {
            if ($command === 'config:cache') {
                file_put_contents($this->app->getCachedConfigPath(), '<?php return [];');

                // config:cache boots a second app, and Livewire boots with it.
                $other = new Application($this->tmp);
                Container::setInstance($other);
                Facade::setFacadeApplication($other);
                ComponentHookRegistry::boot();
            }

            return 0;
        }
    });

    try {
        Livewire::test(RunsOptimizeStep::class)->call('optimize')->call('$refresh')->assertOk();
    } finally {
        [$_SERVER['APP_CONFIG_CACHE'], $_ENV['APP_CONFIG_CACHE']] = $previous;
    }
});

it('lets the index.php of a phpvms 7 split layout set the public path', function (): void {
    require base_path('bootstrap/autoload.php');
    $container = $this->app;

    try {
        $app = new Application($this->tmp);
        // @phpstan-ignore method.notFound
        $app->setPublicPath($this->tmp.'/public_html');
    } finally {
        Application::setInstance($container);
    }

    expect($app->publicPath())->toBe($this->tmp.'/public_html');
});

it('skips a phpvms 7 module with a registry ID and tells the admins, but not a broken 8.x addon', function (): void {
    Notification::fake();
    Addon::query()->delete();
    app(KvpService::class)->save('phpvms7_modules', []);
    $admin = User::factory()->create();
    $admin->assignRole(Role::firstOrCreate(['name' => Role::superAdminName(), 'guard_name' => 'web']));

    foreach (['Old' => 'App\Contracts\Modules\ServiceProvider', 'Broken' => 'App\Contracts\Addons\Gone'] as $name => $base) {
        from7Files($this->tmp.'/addons/'.$name, [
            'manifest.json'      => json_encode(addonManifest(['name' => $name, 'registry_id' => 'acme/'.$name, 'providers' => ["Modules\\{$name}\\Providers\\Main"]])),
            'composer.json'      => json_encode(['autoload' => ['psr-4' => ["Modules\\{$name}\\" => '.']]]),
            'Providers/Main.php' => "<?php\n\nnamespace Modules\\{$name}\\Providers;\n\nuse {$base};\n",
        ]);
    }

    $discovery = app(AddonDiscoveryService::class);
    $discovery->discoverNewAddons();
    $discovery->rebuildCache();

    expect(Addon::pluck('name')->all())->toContain('Broken')->not->toContain('Old')
        ->and($this->tmp.'/addons/Old/Providers/Main.php')->toBeFile();
    Notification::assertSentTo($admin, DatabaseNotification::class, fn (DatabaseNotification $n): bool => str_contains((string) $n->data['body'], 'Old') && !str_contains((string) $n->data['body'], 'Broken'));
});

it('does not write to the addons table while a migration is pending', function (): void {
    Addon::query()->delete();
    from7Files($this->tmp.'/addons/New', [
        'manifest.json' => json_encode(addonManifest(['name' => 'New', 'registry_id' => 'acme/new'])),
        'composer.json' => json_encode(['autoload' => ['psr-4' => ['Modules\\New\\' => '.']]]),
    ]);
    DB::table('migrations')->where('migration', '2026_06_04_000001_create_addons_table')->delete();

    app(AddonDiscoveryService::class)->run();

    expect(Addon::count())->toBe(0);
});

it('moves a phpvms 7 site from a custom theme to Airside, and leaves a bundled one', function (string $before, string $after): void {
    app(KvpService::class)->save('upgraded_from_7', true);
    $settings = app(GeneralSettings::class);
    $settings->theme = $before;
    $settings->save();

    (require database_path('migrations_data/2026_12_26_000000_switch_phpvms_7_custom_theme.php'))->up();

    $settings->refresh();

    expect($settings->theme)->toBe($after);
})->with([['MyTheme', 'airside'], ['beta', 'beta']]);

it('stores J for a flight type no page can show', function (): void {
    $flight = Flight::factory()->create(['flight_type' => '0']);

    expect($flight->refresh()->flight_type->value)->toBe('J');

    $lower = Flight::factory()->create();
    $known = Flight::factory()->create(['flight_type' => 'C']);
    DB::table('flights')->where('id', $flight->id)->update(['flight_type' => '0']);
    DB::table('flights')->where('id', $lower->id)->update(['flight_type' => 'c']);
    (require database_path('migrations_data/2026_12_26_000001_fix_unknown_flight_types.php'))->up();

    expect(DB::table('flights')->whereIn('id', [$flight->id, $lower->id, $known->id])->pluck('flight_type', 'id')->all())
        ->toEqual([$flight->id => 'J', $lower->id => 'J', $known->id => 'C']);
});
