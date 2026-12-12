<?php

declare(strict_types=1);

use App\Features\Addons\AddonRegistry;
use App\Features\Addons\Support\AddonAssetLinker;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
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
