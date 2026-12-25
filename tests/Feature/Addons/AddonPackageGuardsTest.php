<?php

declare(strict_types=1);

use App\Exceptions\AddonInstallException;
use App\Features\Addons\AddonRegistry;
use App\Features\Addons\Sources\ZipSource;
use App\Features\Addons\Support\RegistrySignatureVerifier;
use App\Models\Addon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Modules\AddonManager\Jobs\InstallAddonJob;
use Modules\AddonManager\Support\InstallProgress;

beforeEach(function (): void {
    $this->work = sys_get_temp_dir().'/guards-'.uniqid('', true);
    File::ensureDirectoryExists($this->work);
    Config::set('addons.paths.root', $this->work.'/addons');
    Config::set('addons.paths.staging', $this->work.'/staging');
    Cache::flush();
    Addon::query()->delete();
});

afterEach(function (): void {
    File::deleteDirectory($this->work);
});

function guardZip(string $work, string $registryId, string $version, array $extra = []): string
{
    $path = $work.'/'.uniqid().'.zip';
    $zip = new ZipArchive();
    $zip->open($path, ZipArchive::CREATE);
    $zip->addFromString('manifest.json', json_encode(addonManifest(['name' => 'Guarded', 'registry_id' => $registryId, 'version' => $version, 'providers' => []])));
    $zip->addFromString('composer.json', json_encode(['autoload' => ['psr-4' => ['Modules\\Guarded\\' => '']]]));

    foreach ($extra as $name => $contents) {
        $zip->addFromString($name, $contents);
    }

    $zip->close();

    return $path;
}

it('refuses an update that is another addon or an older version', function (string $registryId, string $version, string $installed = '2.0.0'): void {
    $registry = app(AddonRegistry::class);
    $registry->install(new ZipSource(guardZip($this->work, 'acme/guarded', $installed)));

    expect(fn () => $registry->update('Guarded', new ZipSource(guardZip($this->work, $registryId, $version))))
        ->toThrow(AddonInstallException::class)
        ->and(Addon::query()->sole()->version)->toBe($installed);
})->with([
    'another addon'                => ['acme/other', '3.0.0'],
    'older version'                => ['acme/guarded', '1.9.0'],
    'pre-release of the installed' => ['acme/guarded', '2.0.0-rc1'],
    'preview of the installed'     => ['acme/guarded', '2.0.0-preview1'],
    'earlier pre-release'          => ['acme/guarded', '2.0.0-rc1', '2.0.0-rc2'],
]);

it('refuses to install another addon than the one asked for', function (): void {
    app(AddonRegistry::class)->install(new ZipSource(guardZip($this->work, 'acme/other', '1.0.0')), 'acme/guarded');
})->throws(AddonInstallException::class, 'not "acme/guarded"');

it('refuses a zip over the limits, counted by unpacked bytes', function (string $limit, int $value): void {
    Config::set($limit, $value);
    $path = guardZip($this->work, 'acme/guarded', '1.0.0', ['big.bin' => str_repeat('A', 100_000)]);
    // The zip header says 10 bytes for the big entry.
    file_put_contents($path, str_replace(pack('V', 100_000), pack('V', 10), File::get($path)));

    expect(fn (): string => new ZipSource($path)->fetch($this->work.'/out'))->toThrow(AddonInstallException::class, 'more than');
})->with([
    'bytes' => ['addons.max_unpacked_bytes', 50_000],
    'files' => ['addons.max_files', 2],
]);

it('refuses a signed registry answer that is not for this request', function (array $signed, string $error): void {
    Config::set('addon-manager.registry_url', 'https://registry.test');
    $keys = sodium_crypto_sign_keypair();
    setting_save('registry.public_key', base64_encode(sodium_crypto_sign_publickey($keys)));
    $body = json_encode(['url' => 'https://cdn.test/a.zip', 'sha256' => 'x', ...$signed]);

    Http::fake([
        'registry.test/v1/registry/packages' => Http::response(['data' => [['registry_id' => 'acme/guarded', 'version' => '2.0.0', 'release_id' => 'r']]]),
        'registry.test/*'                    => Http::response($body, 200, [
            'Registry-Signature' => base64_encode(sodium_crypto_sign_detached($body, sodium_crypto_sign_secretkey($keys))),
        ]),
    ]);

    expect(app(RegistrySignatureVerifier::class)->verify($body, base64_encode(sodium_crypto_sign_detached($body, sodium_crypto_sign_secretkey($keys)))))->toBeTrue();

    InstallAddonJob::dispatchSync('acme/guarded', '2.0.0', false, 0);

    expect(InstallProgress::get('acme/guarded')['message'])->toContain($error);
    Http::assertNotSent(fn ($request): bool => str_contains($request->url(), 'cdn.test'));
})->with([
    'addon'   => [['name' => 'acme/other'], 'different addon'],
    'version' => [['version' => '1.0.0'], 'different version'],
    'expired' => [['expires_at' => '2020-01-01T00:00:00Z'], 'expired'],
]);
