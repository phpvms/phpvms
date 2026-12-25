<?php

declare(strict_types=1);

use App\Features\Setup\Support\LegacyFiles;
use Illuminate\Support\Facades\File;

test('only unchanged release files and the old package cache are removed', function (): void {
    $site = storage_path('framework/testing/legacy-'.uniqid());
    File::ensureDirectoryExists($site.'/bootstrap/cache');
    File::put($site.'/unchanged.php', "<?php\r\n// shipped\r\n");
    File::put($site.'/edited.php', "<?php\n// mine\n");
    File::put($site.'/bootstrap/cache/packages.php', "<?php return ['santigarcor/laratrust' => []];");
    File::put($site.'/bootstrap/cache/services.php', '<?php return [];');

    $hashes = [hash('sha256', "<?php\n// shipped\n")];
    $blocked = LegacyFiles::clean($site, ['unchanged.php' => $hashes, 'edited.php' => $hashes]);

    expect($blocked)->toBe(['edited.php'])
        ->and(file_exists($site.'/unchanged.php'))->toBeFalse()
        ->and(file_exists($site.'/edited.php'))->toBeTrue()
        ->and(glob($site.'/bootstrap/cache/*.php'))->toBe([]);

    File::deleteDirectory($site);
});

test('no file of this version is on the removal list', function (): void {
    $listed = array_keys(require base_path('bootstrap/v7-files.php'));

    expect(array_filter($listed, fn (string $path): bool => file_exists(base_path($path))))->toBe([]);
});
