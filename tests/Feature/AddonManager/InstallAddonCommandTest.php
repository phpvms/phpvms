<?php

declare(strict_types=1);

use App\Features\Addons\AddonAutoLoader;
use App\Features\Addons\AddonRegistry;
use App\Features\Addons\Support\BootCache;
use App\Features\Addons\Support\RegistrySignatureVerifier;
use App\Models\Addon;
use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Modules\AddonManager\Console\Commands\InstallAddon;
use Modules\AddonManager\Jobs\InstallAddonJob;
use Modules\AddonManager\Services\RegistryClient;
use Modules\AddonManager\Support\InstallProgress;

/**
 * `addons:install` and the Idempotency-Key the install job sends when it mints
 * a download.
 */
beforeEach(function (): void {
    app(BootCache::class)->delete();
    $this->artisan('phpvms:addons-prime')->assertSuccessful();
    app(AddonAutoLoader::class)->register(app());

    // Registered by hand: addons-prime caches the console app before the
    // module's commands register (see CheckUpdatesTest).
    Artisan::registerCommand(app(InstallAddon::class));

    $this->work = sys_get_temp_dir().'/addon-cli-'.uniqid('', true);
    File::ensureDirectoryExists($this->work);

    config([
        'addons.paths.root'          => $this->work.'/addons',
        'addons.paths.staging'       => $this->work.'/staging',
        'addon-manager.registry_url' => 'https://registry.test',
    ]);

    Cache::flush();
    Addon::query()->delete();

    $keypair = sodium_crypto_sign_keypair();
    setting_save('registry.public_key', base64_encode(sodium_crypto_sign_publickey($keypair)));
    $this->secret = sodium_crypto_sign_secretkey($keypair);
});

afterEach(function (): void {
    File::deleteDirectory($this->work);
    app(BootCache::class)->delete();
});

/**
 * Serve acme/demo at $version from a fake registry: the catalog, a signed
 * mint (or $mintStatus) and the artifact.
 */
function serveDemoRelease(string $work, string $secret, string $version, int $mintStatus = 200): void
{
    $zipPath = sprintf('%s/demo-%s.zip', $work, $version);
    $zip = new ZipArchive();
    $zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    $zip->addFromString('manifest.json', json_encode(addonManifest([
        'name'        => 'Demo Addon',
        'registry_id' => 'acme/demo',
        'version'     => $version,
        'providers'   => [],
    ])));
    $zip->addFromString('composer.json', json_encode(['autoload' => ['psr-4' => ['Modules\\Demo\\' => '']]]));
    $zip->close();

    $url = sprintf('https://cdn.test/demo-%s.zip', $version);
    $body = json_encode(['name' => 'acme/demo', 'version' => $version, 'url' => $url, 'sha256' => hash_file('sha256', $zipPath)]);
    $signature = base64_encode(sodium_crypto_sign_detached($body, $secret));

    // Http::fake() stubs accumulate and the first match wins, so the catalog
    // stub reads the latest version from here rather than being re-faked.
    $GLOBALS['demoCatalogVersion'] = $version;

    Http::fake([
        sprintf('registry.test/v1/registry/releases/rel-%s/download', $version) => Http::response($mintStatus === 200 ? $body : '', $mintStatus, ['Registry-Signature' => $signature]),
        $url                                                                    => Http::response(File::get($zipPath), 200),
        'registry.test/v1/registry/packages'                                    => fn (): PromiseInterface => Http::response(['data' => [[
            'registry_id' => 'acme/demo',
            'version'     => $GLOBALS['demoCatalogVersion'],
            'release_id'  => 'rel-'.$GLOBALS['demoCatalogVersion'],
        ]]], 200),
    ]);
}

/** @return list<string> the Idempotency-Key of every mint request sent */
function mintIdempotencyKeys(): array
{
    return Http::recorded()
        ->map(fn (array $pair): Request => $pair[0])
        ->filter(fn (Request $request): bool => str_contains($request->url(), '/download'))
        ->map(fn (Request $request): string => $request->header('Idempotency-Key')[0] ?? '')
        ->values()
        ->all();
}

it('installs an add-on from the registry', function (): void {
    serveDemoRelease($this->work, $this->secret, '1.0.0');

    $this->artisan('addons:install', ['registry_id' => 'acme/demo@1.0.0'])
        ->expectsOutputToContain('acme/demo 1.0.0 installed')
        ->assertSuccessful();

    expect(Addon::where('registry_id', 'acme/demo')->value('version'))->toBe('1.0.0')
        ->and(mintIdempotencyKeys())->toHaveCount(1)
        ->and(Str::isUuid(mintIdempotencyKeys()[0]))->toBeTrue();
});

it('updates an add-on that is already installed', function (): void {
    serveDemoRelease($this->work, $this->secret, '1.0.0');
    $this->artisan('addons:install', ['registry_id' => 'acme/demo'])->assertSuccessful();

    serveDemoRelease($this->work, $this->secret, '1.1.0');
    $this->artisan('addons:install', ['registry_id' => 'acme/demo', '--no-migrations' => true])->assertSuccessful();

    expect(Addon::where('registry_id', 'acme/demo')->sole()->version)->toBe('1.1.0');
});

it('refuses a version that is not the current one', function (): void {
    serveDemoRelease($this->work, $this->secret, '1.0.0');

    $this->artisan('addons:install', ['registry_id' => 'acme/demo@0.9.0'])
        ->expectsOutputToContain('acme/demo@0.9.0 is not the current version of acme/demo. Only acme/demo@1.0.0 can be installed.')
        ->assertFailed();

    expect(Addon::where('registry_id', 'acme/demo')->exists())->toBeFalse();
    Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), '/download'));
});

it('fails for an add-on the catalog does not list', function (): void {
    serveDemoRelease($this->work, $this->secret, '1.0.0');

    $this->artisan('addons:install', ['registry_id' => 'acme/missing'])
        ->expectsOutputToContain('acme/missing is not in the registry catalog.')
        ->assertFailed();
});

it('fails with the reason when the install itself fails', function (): void {
    serveDemoRelease($this->work, $this->secret, '1.0.0', mintStatus: 503);

    $this->artisan('addons:install', ['registry_id' => 'acme/demo'])
        ->expectsOutputToContain('This release is not ready to download yet')
        ->assertFailed();

    expect(Addon::where('registry_id', 'acme/demo')->exists())->toBeFalse();
});

it('sends the same Idempotency-Key when a queued install is retried', function (): void {
    serveDemoRelease($this->work, $this->secret, '1.0.0', mintStatus: 503);

    $job = new InstallAddonJob('acme/demo', '1.0.0', false, 0);
    $run = fn (InstallAddonJob $attempt) => $attempt->handle(app(RegistryClient::class), app(RegistrySignatureVerifier::class), app(AddonRegistry::class));

    // A queued retry runs a fresh copy of the serialized job.
    $run(unserialize(serialize($job)));
    $run(unserialize(serialize($job)));
    $run(new InstallAddonJob('acme/demo', '1.0.0', false, 0));

    [$first, $retry, $another] = mintIdempotencyKeys();

    expect($first)->toBe($job->idempotencyKey)
        ->and($retry)->toBe($first)
        ->and($another)->not->toBe($first);
});

it('refuses an @ version that is not a valid version', function (string $argument, string $version): void {
    serveDemoRelease($this->work, $this->secret, '1.0.0');

    $this->artisan('addons:install', ['registry_id' => $argument])
        ->expectsOutputToContain(sprintf('"%s" is not a valid version.', $version))
        ->assertFailed();

    Http::assertNothingSent();
})->with([
    'empty'    => ['acme/demo@', ''],
    'words'    => ['acme/demo@latest', 'latest'],
    'two dots' => ['acme/demo@1.0', '1.0'],
]);

it('refuses an add-on this site cannot run, with the reason the page shows', function (): void {
    Http::fake(['registry.test/v1/registry/packages' => Http::response(['data' => [[
        'registry_id' => 'acme/demo',
        'version'     => '1.0.0',
        'release_id'  => 'rel-1.0.0',
        'versions'    => ['phpvms' => '999.0'],
    ]]], 200)]);

    $this->artisan('addons:install', ['registry_id' => 'acme/demo'])
        ->expectsOutputToContain('acme/demo cannot be installed: requires phpvms ≥ 999.0')
        ->assertFailed();

    Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), '/download'));
});

it('refuses to replace an installed add-on with an older catalog version', function (): void {
    serveDemoRelease($this->work, $this->secret, '1.1.0');
    $this->artisan('addons:install', ['registry_id' => 'acme/demo'])->assertSuccessful();

    serveDemoRelease($this->work, $this->secret, '1.0.0');

    $this->artisan('addons:install', ['registry_id' => 'acme/demo'])
        ->expectsOutputToContain("acme/demo 1.1.0 is installed, which is newer than the catalog's 1.0.0.")
        ->assertFailed();

    expect(Addon::where('registry_id', 'acme/demo')->sole()->version)->toBe('1.1.0');
});

it('fails when the registry cannot be reached and only a cached catalog is left', function (): void {
    Http::fake(['registry.test/v1/registry/packages' => Http::sequence()
        ->push(['data' => [['registry_id' => 'acme/demo', 'version' => '1.0.0', 'release_id' => 'rel-1.0.0']]], 200)
        ->push('', 500)]);
    app(RegistryClient::class)->refresh();

    $this->artisan('addons:install', ['registry_id' => 'acme/demo'])
        ->expectsOutputToContain('Could not reach the registry')
        ->assertFailed();

    Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), '/download'));
});

it('finds the add-on in the catalog whatever the case of the id', function (): void {
    serveDemoRelease($this->work, $this->secret, '1.0.0');

    $this->artisan('addons:install', ['registry_id' => 'ACME/Demo@1.0.0'])
        ->expectsOutputToContain('acme/demo 1.0.0 installed')
        ->assertSuccessful();

    expect(Addon::where('registry_id', 'acme/demo')->exists())->toBeTrue();
});

it('runs a job queued before it carried an Idempotency-Key', function (): void {
    serveDemoRelease($this->work, $this->secret, '1.0.0');

    // Serialize a job, then drop the key, as a payload queued by the old code would be.
    $payload = serialize(new InstallAddonJob('acme/demo', '1.0.0', false, 0));
    $payload = preg_replace('/s:14:"idempotencyKey";s:36:"[^"]+";/', '', $payload, 1, $removed);
    $payload = preg_replace_callback('/^O:(\d+):"([^"]+)":(\d+):/', fn (array $m): string => sprintf('O:%s:"%s":%d:', $m[1], $m[2], $m[3] - 1), $payload);

    expect($removed)->toBe(1);

    $job = unserialize($payload);
    $job->handle(app(RegistryClient::class), app(RegistrySignatureVerifier::class), app(AddonRegistry::class));

    expect(InstallProgress::get('acme/demo')['status'])->toBe('done')
        ->and(Str::isUuid(mintIdempotencyKeys()[0] ?? ''))->toBeTrue();
});
