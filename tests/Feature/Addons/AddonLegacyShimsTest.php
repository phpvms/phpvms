<?php

declare(strict_types=1);

use App\Contracts\Enum;
use App\Features\Addons\AddonRegistry;
use App\Models\Addon;
use App\Models\Rank;
use App\Models\Subfleet;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Nwidart\Modules\Facades\Module;

it('lets a 7.x enum give labels and select entries', function (): void {
    $enum = new class() extends Enum
    {
        public static array $labels = [1 => 'First', 2 => 'Second'];
    };

    expect($enum::label(2))->toBe('Second')
        ->and($enum::select(true))->toBe([0 => '', 1 => 'First', 2 => 'Second']);
});

it('answers the Module facade and module_path() from the add-on registry', function (): void {
    Addon::factory()->create(['name' => 'LegacyFixture', 'path' => '/tmp/legacy-fixture', 'enabled' => true]);

    expect(Module::isEnabled('legacyfixture'))->toBeTrue()
        ->and(Module::find('Missing'))->toBeNull()
        ->and(module_path('LegacyFixture', '/Routes/web.php'))->toBe('/tmp/legacy-fixture/Routes/web.php');
});

it('returns the subfleets the rank allows from getAllowableSubfleets()', function (): void {
    updateSetting('operations.restrict_aircraft_to_rank', true);
    $rank = Rank::factory()->create();
    $allowed = Subfleet::factory()->create();
    Subfleet::factory()->create();
    $rank->subfleets()->attach($allowed->id);
    $user = User::factory()->create(['rank_id' => $rank->id]);

    expect(app(UserService::class)->getAllowableSubfleets($user)->pluck('id')->all())->toBe([$allowed->id]);
});

it('runs and rolls back migrations kept in Database/migrations', function (): void {
    $root = sys_get_temp_dir().'/addon-legacy-migrations-'.uniqid('', true);
    $dir = $root.'/legacyfixture';
    Config::set('addons.paths.root', $root);
    File::ensureDirectoryExists($dir.'/Database/migrations');
    File::put($dir.'/manifest.json', json_encode(addonManifest(['name' => 'LegacyFixture', 'registry_id' => 'acme/legacy-fixture', 'providers' => []])));
    File::put($dir.'/Database/migrations/2020_01_01_000000_create_legacy_fixture.php', <<<'PHP'
        <?php

        use Illuminate\Database\Migrations\Migration;
        use Illuminate\Database\Schema\Blueprint;
        use Illuminate\Support\Facades\Schema;

        return new class() extends Migration
        {
            public function up(): void
            {
                Schema::create('legacy_fixture', fn (Blueprint $table) => $table->id());
            }

            public function down(): void
            {
                Schema::drop('legacy_fixture');
            }
        };
        PHP);
    Addon::factory()->create(['name' => 'LegacyFixture', 'registry_id' => 'acme/legacy-fixture', 'path' => $dir, 'enabled' => false]);

    app(AddonRegistry::class)->enable('LegacyFixture');
    expect(Schema::hasTable('legacy_fixture'))->toBeTrue();

    app(AddonRegistry::class)->delete('LegacyFixture', removeTables: true);
    expect(Schema::hasTable('legacy_fixture'))->toBeFalse();

    File::deleteDirectory($root);
});
