<?php

declare(strict_types=1);

use App\Events\AddonInstalled;
use App\Events\AddonUpdated;
use App\Features\Addons\AddonAutoLoader;
use App\Features\Addons\AddonRegistry;
use App\Features\Addons\Support\BootCache;
use App\Features\Addons\Support\RegistrySignatureVerifier;
use App\Features\Addons\Support\TimeLimit;
use App\Models\Addon;
use App\Models\User;
use App\Services\CronService;
use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Modules\AddonManager\Jobs\InstallAddonJob;
use Modules\AddonManager\Services\RegistryClient;
use Modules\AddonManager\Support\InstallProgress;

beforeEach(function (): void {
    // Autoload the addon-manager module from the real modules dir first…
    app(BootCache::class)->delete();
    $this->artisan('phpvms:addons-prime')->assertSuccessful();
    app(AddonAutoLoader::class)->register(app());

    // …then redirect install targets to a scratch dir.
    $this->work = sys_get_temp_dir().'/addon-install-'.uniqid('', true);
    File::ensureDirectoryExists($this->work);

    // install()/update() place files in the addon root, which is where this
    // suite's path assertions look.
    $this->installed = $this->work.'/addons';

    config([
        'addons.paths.root'          => $this->installed,
        'addons.paths.staging'       => $this->work.'/staging',
        'addon-manager.registry_url' => 'https://registry.test',
    ]);

    Cache::flush();

    $this->secret = pinRegistryKeypair();
    $this->user = User::factory()->create();
});

afterEach(function (): void {
    File::deleteDirectory($this->work);
});

function pinRegistryKeypair(): string
{
    $kp = sodium_crypto_sign_keypair();
    setting_save('registry.public_key', base64_encode(sodium_crypto_sign_publickey($kp)));

    return sodium_crypto_sign_secretkey($kp);
}

/** Build a minimal installable addon zip; optionally include a failing migration. */
function buildAddonZip(string $zipPath, string $registryId, string $version, bool $failingMigration = false): string
{
    $zip = new ZipArchive();
    $zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    $zip->addFromString('manifest.json', json_encode(addonManifest([
        'name'        => 'Demo Addon',
        'registry_id' => $registryId,
        'version'     => $version,
        'providers'   => [],
        'database'    => ['tables' => ['demo_things']],
    ])));
    $zip->addFromString('composer.json', json_encode(['autoload' => ['psr-4' => ['Modules\\Demo\\' => '']]]));

    if ($failingMigration) {
        $zip->addFromString('database/migrations/2026_01_01_000000_boom.php', <<<'PHP'
<?php
use Illuminate\Database\Migrations\Migration;
return new class extends Migration {
    public function up(): void { throw new \RuntimeException('boom'); }
};
PHP);
    }

    $zip->close();

    return $zipPath;
}

/**
 * Fake the mint + artifact endpoints for one version. Signs the mint body with
 * the test secret unless $wrongSecret is given (bad-signature case).
 */
function fakeRegistry(string $registryId, string $version, string $zipPath, string $secret, ?string $shaOverride = null, ?string $signWith = null): void
{
    $sha = $shaOverride ?? hash_file('sha256', $zipPath);
    $url = sprintf('https://cdn.test/%s.zip', $version);
    $body = json_encode(['name' => $registryId, 'version' => $version, 'url' => $url, 'sha256' => $sha]);
    $sig = base64_encode(sodium_crypto_sign_detached($body, $signWith ?? $secret));

    // Version-specific stub URLs: Http::fake() accumulates stubs across calls and
    // first-match wins, so a shared wildcard would replay an exhausted stream on
    // the second install. Per-version URLs keep v1 and v2 independent. The catalog
    // URL is shared, so its stub reads the version set here and is re-synced.
    $GLOBALS['fakeRegistryCatalog'] = [['registry_id' => $registryId, 'version' => $version, 'release_id' => 'rel-'.$version]];

    Http::fake([
        sprintf('registry.test/v1/registry/releases/rel-%s/download', $version) => Http::response($body, 200, ['Registry-Signature' => $sig]),
        sprintf('cdn.test/%s.zip', $version)                                    => Http::response(File::get($zipPath), 200),
        'registry.test/v1/registry/packages'                                    => fn (): PromiseInterface => Http::response(['data' => $GLOBALS['fakeRegistryCatalog']], 200),
    ]);

    app(RegistryClient::class)->refresh();
}

function runInstall(string $registryId, string $version, bool $migrations, int $userId): void
{
    new InstallAddonJob($registryId, $version, $migrations, $userId)->handle(
        app(RegistryClient::class),
        app(RegistrySignatureVerifier::class),
        app(AddonRegistry::class),
    );
}

it('installs a verified addon (happy path)', function (): void {
    $zip = buildAddonZip($this->work.'/demo.zip', 'acme/demo', '1.0.0');
    fakeRegistry('acme/demo', '1.0.0', $zip, $this->secret);

    runInstall('acme/demo', '1.0.0', false, $this->user->id);

    expect(Addon::where('registry_id', 'acme/demo')->exists())->toBeTrue();
    expect(InstallProgress::get('acme/demo')['status'])->toBe('done');
    expect(DB::table('notifications')->where('notifiable_id', $this->user->id)->count())->toBe(1);
});

it('autoloads addon classes before running migrations', function (bool $updating): void {
    if ($updating) {
        $v1 = buildAddonZip($this->work.'/demo-v1.zip', 'acme/demo', '1.0.0');
        fakeRegistry('acme/demo', '1.0.0', $v1, $this->secret);
        runInstall('acme/demo', '1.0.0', false, $this->user->id);
    }

    $namespace = 'Modules\\MigrationDemo'.str_replace('.', '', uniqid('', true));
    $zipPath = buildAddonZip($this->work.'/demo.zip', 'acme/demo', '2.0.0');
    $zip = new ZipArchive();
    $zip->open($zipPath);
    $zip->addFromString('composer.json', json_encode([
        'autoload' => ['psr-4' => [$namespace.'\\' => 'app/']],
    ]));
    $zip->addFromString('app/Support/Permissions.php', str_replace('ADDON_NAMESPACE', $namespace, <<<'PHP'
<?php
namespace ADDON_NAMESPACE\Support;
final class Permissions
{
    public const ADMIN = 'demo:admin';
}
PHP));
    $zip->addFromString('database/migrations/2026_01_01_000000_create_demo_permissions.php', str_replace('ADDON_NAMESPACE', $namespace, <<<'PHP'
<?php
use ADDON_NAMESPACE\Support\Permissions;
use App\Models\Permission;
use Illuminate\Database\Migrations\Migration;
return new class extends Migration {
    public function up(): void
    {
        Permission::firstOrCreate(['name' => Permissions::ADMIN, 'guard_name' => 'web']);
    }
};
PHP));
    $zip->close();
    fakeRegistry('acme/demo', '2.0.0', $zipPath, $this->secret);

    expect(class_exists($namespace.'\\Support\\Permissions', false))->toBeFalse();

    runInstall('acme/demo', '2.0.0', true, $this->user->id);

    $progress = InstallProgress::get('acme/demo');
    expect($progress['status'])->toBe('done', $progress['message']);
    expect(Addon::where('registry_id', 'acme/demo')->value('version'))->toBe('2.0.0');
    $this->assertDatabaseHas('permissions', ['name' => 'demo:admin', 'guard_name' => 'web']);
})->with(['fresh install' => false, 'update' => true]);

it('rejects a bad signature and downloads nothing', function (): void {
    $zip = buildAddonZip($this->work.'/demo.zip', 'acme/demo', '1.0.0');
    $wrongKp = sodium_crypto_sign_keypair();
    fakeRegistry('acme/demo', '1.0.0', $zip, $this->secret, signWith: sodium_crypto_sign_secretkey($wrongKp));

    runInstall('acme/demo', '1.0.0', false, $this->user->id);

    expect(Addon::where('registry_id', 'acme/demo')->exists())->toBeFalse();
    expect(InstallProgress::get('acme/demo')['status'])->toBe('error');
    expect(InstallProgress::get('acme/demo')['message'])->toContain('did not match the pinned public key');
    Http::assertNotSent(fn ($request): bool => str_contains((string) $request->url(), 'cdn.test'));
});

it('rejects a checksum mismatch', function (): void {
    $zip = buildAddonZip($this->work.'/demo.zip', 'acme/demo', '1.0.0');
    fakeRegistry('acme/demo', '1.0.0', $zip, $this->secret, shaOverride: str_repeat('0', 64));

    runInstall('acme/demo', '1.0.0', false, $this->user->id);

    expect(Addon::where('registry_id', 'acme/demo')->exists())->toBeFalse();
    expect(InstallProgress::get('acme/demo')['status'])->toBe('error');
});

it('fails clearly and refreshes the catalog on a yanked release (404)', function (): void {
    Http::fake([
        'registry.test/v1/registry/releases/*/download' => Http::response(['error' => 'not_found'], 404),
        'registry.test/v1/registry/packages'            => Http::response(['data' => [['registry_id' => 'acme/demo', 'version' => '1.0.0', 'release_id' => 'rel-1.0.0']]], 200),
    ]);

    runInstall('acme/demo', '1.0.0', false, $this->user->id);

    expect(Addon::where('registry_id', 'acme/demo')->exists())->toBeFalse();
    expect(InstallProgress::get('acme/demo')['message'])->toContain('no longer available');
    Http::assertSent(fn ($request): bool => str_contains((string) $request->url(), '/v1/registry/packages'));
});

it('does not mint when the catalog lists a different version', function (): void {
    Http::fake([
        'registry.test/v1/registry/packages' => Http::response(['data' => [['registry_id' => 'acme/demo', 'version' => '2.0.0', 'release_id' => 'rel-2.0.0']]], 200),
    ]);

    runInstall('acme/demo', '1.0.0', false, $this->user->id);

    expect(InstallProgress::get('acme/demo')['message'])->toContain('no longer available');
    Http::assertNotSent(fn ($request): bool => str_contains((string) $request->url(), '/download'));
});

it('rolls back a fresh install when migrations fail', function (): void {
    $zip = buildAddonZip($this->work.'/demo.zip', 'acme/demo', '1.0.0', failingMigration: true);
    fakeRegistry('acme/demo', '1.0.0', $zip, $this->secret);

    runInstall('acme/demo', '1.0.0', true, $this->user->id);

    expect(Addon::where('registry_id', 'acme/demo')->exists())->toBeFalse();
    expect(File::isDirectory($this->installed.'/acme-demo'))->toBeFalse();
    expect(InstallProgress::get('acme/demo')['status'])->toBe('error');
});

it('restores the previous version when an update migration fails', function (): void {
    // Install v1 cleanly.
    $v1 = buildAddonZip($this->work.'/demo-v1.zip', 'acme/demo', '1.0.0');
    fakeRegistry('acme/demo', '1.0.0', $v1, $this->secret);
    runInstall('acme/demo', '1.0.0', false, $this->user->id);
    expect(Addon::where('registry_id', 'acme/demo')->value('version'))->toBe('1.0.0');

    // Update to v2 whose migration throws.
    $v2 = buildAddonZip($this->work.'/demo-v2.zip', 'acme/demo', '2.0.0', failingMigration: true);
    fakeRegistry('acme/demo', '2.0.0', $v2, $this->secret);
    runInstall('acme/demo', '2.0.0', true, $this->user->id);

    $addon = Addon::where('registry_id', 'acme/demo')->first();
    expect($addon)->not->toBeNull();
    expect($addon->version)->toBe('1.0.0');
    expect($addon->enabled)->toBeTrue();
    expect(File::exists($this->installed.'/acme-demo/manifest.json'))->toBeTrue();
});

it('applies WithoutOverlapping per registry id', function (): void {
    $middleware = new InstallAddonJob('acme/demo', '1.0.0', false, $this->user->id)->middleware();

    expect($middleware[0])->toBeInstanceOf(WithoutOverlapping::class);
});

it('dispatches to the queue only when a live cron will drain it', function (): void {
    Bus::fake();
    $this->mock(TimeLimit::class, fn ($m) => $m->shouldReceive('lift')->andReturn(30));
    $this->mock(CronService::class, fn ($m) => $m->shouldReceive('cronProblemExists')->andReturnFalse());

    // sync driver → always inline.
    config(['queue.default' => 'sync']);
    expect(InstallAddonJob::dispatchFor('acme/demo', '1.0.0', false, $this->user->id))->toBeTrue();

    // cron-drain enabled AND cron is alive → async.
    config(['queue.default' => 'database', 'phpvms.run_queued_jobs_in_cron' => true]);
    expect(InstallAddonJob::dispatchFor('acme/demo', '1.0.0', false, $this->user->id))->toBeFalse();
    Bus::assertDispatched(InstallAddonJob::class);
});

it('falls back to sync when cron-drain is enabled but the cron is dead', function (): void {
    Bus::fake();
    $this->mock(CronService::class, fn ($m) => $m->shouldReceive('cronProblemExists')->andReturnTrue());

    config(['queue.default' => 'database', 'phpvms.run_queued_jobs_in_cron' => true]);

    expect(InstallAddonJob::dispatchFor('acme/demo', '1.0.0', false, $this->user->id))->toBeTrue();
});

it('actually installs when run synchronously (real inline execution)', function (): void {
    $zip = buildAddonZip($this->work.'/demo.zip', 'acme/demo', '1.0.0');
    fakeRegistry('acme/demo', '1.0.0', $zip, $this->secret);
    config(['queue.default' => 'sync']);

    expect(InstallAddonJob::dispatchFor('acme/demo', '1.0.0', false, $this->user->id))->toBeTrue();
    expect(Addon::where('registry_id', 'acme/demo')->exists())->toBeTrue();
});

it('updates an installed addon to a newer version', function (): void {
    $v1 = buildAddonZip($this->work.'/demo-v1.zip', 'acme/demo', '1.0.0');
    fakeRegistry('acme/demo', '1.0.0', $v1, $this->secret);
    runInstall('acme/demo', '1.0.0', false, $this->user->id);

    $v2 = buildAddonZip($this->work.'/demo-v2.zip', 'acme/demo', '2.0.0');
    fakeRegistry('acme/demo', '2.0.0', $v2, $this->secret);
    runInstall('acme/demo', '2.0.0', false, $this->user->id);

    expect(Addon::where('registry_id', 'acme/demo')->value('version'))->toBe('2.0.0');
    expect(InstallProgress::get('acme/demo')['status'])->toBe('done');
});

it('dispatches AddonInstalled on a fresh install and AddonUpdated on an update', function (): void {
    Event::fake([AddonInstalled::class, AddonUpdated::class]);

    $v1 = buildAddonZip($this->work.'/demo-v1.zip', 'acme/demo', '1.0.0');
    fakeRegistry('acme/demo', '1.0.0', $v1, $this->secret);
    runInstall('acme/demo', '1.0.0', false, $this->user->id);

    Event::assertDispatched(AddonInstalled::class, fn (AddonInstalled $e): bool => $e->addon->registry_id === 'acme/demo');
    Event::assertNotDispatched(AddonUpdated::class);

    $v2 = buildAddonZip($this->work.'/demo-v2.zip', 'acme/demo', '2.0.0');
    fakeRegistry('acme/demo', '2.0.0', $v2, $this->secret);
    runInstall('acme/demo', '2.0.0', false, $this->user->id);

    Event::assertDispatched(AddonUpdated::class, fn (AddonUpdated $e): bool => $e->addon->version === '2.0.0');
});
