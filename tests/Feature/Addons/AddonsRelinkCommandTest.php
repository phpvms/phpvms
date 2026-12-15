<?php

declare(strict_types=1);

use App\Features\Addons\AddonRegistry;
use App\Features\Addons\Support\AddonAssetLinker;
use App\Models\Addon;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * composer install runs addons:relink, often before a database or the
 * addons table exists; the command must then succeed without linking.
 */
beforeEach(function (): void {
    $this->assets = sys_get_temp_dir().'/addons-relink-'.uniqid('', true);
    Config::set('addons.paths.assets', $this->assets);

    app()->forgetInstance(AddonAssetLinker::class);
    app()->forgetInstance(AddonRegistry::class);
});

afterEach(function (): void {
    File::deleteDirectory($this->assets);
});

it('succeeds quietly and links nothing when the addons table is missing', function (): void {
    Schema::withoutForeignKeyConstraints(fn () => Schema::drop('addons'));

    $this->artisan('addons:relink')
        ->doesntExpectOutputToContain('rror')
        ->assertSuccessful();

    expect(File::exists($this->assets))->toBeFalse();
});

it('succeeds quietly and links nothing when the database cannot be reached', function (): void {
    $default = Config::get('database.default');
    Config::set('database.connections.relink_missing', [
        'driver'   => 'sqlite',
        'database' => $this->assets.'/missing.sqlite',
        'prefix'   => '',
    ]);
    Config::set('database.default', 'relink_missing');

    try {
        $this->artisan('addons:relink')
            ->doesntExpectOutputToContain('rror')
            ->assertSuccessful();
    } finally {
        Config::set('database.default', $default);
        DB::purge('relink_missing');
    }

    expect(File::exists($this->assets))->toBeFalse();
});

it('links the public folder of an enabled addon', function (): void {
    $path = $this->assets.'-addon/Relinked';
    File::ensureDirectoryExists($path.'/public/css');
    File::put($path.'/public/css/app.css', 'body {}');
    Addon::factory()->create(['name' => 'Relinked', 'path' => $path, 'enabled' => true]);

    try {
        $this->artisan('addons:relink')->assertSuccessful();

        expect(is_link($this->assets.'/relinked'))->toBeTrue()
            ->and(File::get($this->assets.'/relinked/css/app.css'))->toBe('body {}');
    } finally {
        File::deleteDirectory($this->assets.'-addon');
    }
});

it('logs a warning when the database cannot be reached', function (): void {
    Log::spy();
    $default = Config::get('database.default');
    Config::set('database.connections.relink_missing', [
        'driver'   => 'sqlite',
        'database' => $this->assets.'/missing.sqlite',
        'prefix'   => '',
    ]);
    Config::set('database.default', 'relink_missing');

    try {
        $this->artisan('addons:relink')->assertSuccessful();
    } finally {
        Config::set('database.default', $default);
        DB::purge('relink_missing');
    }

    Log::shouldHaveReceived('warning')->withArgs(fn (string $message): bool => str_contains($message, 'addons:relink skipped'))->once();
});
