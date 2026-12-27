<?php

use App\Models\Airline;
use App\Models\Flight;
use App\Services\YamlDatabaseService;
use Database\Factories\JournalTransactionsFactory;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Yaml\Yaml;

/**
 * tests/data/seed.yml, with its settings row moved to an id no row holds yet.
 *
 * The seeder matches rows on `id`, and an existing id is updated with its
 * payload kept (`ignore_on_update`). A fixed id is not safe on MySQL, MariaDB
 * or PostgreSQL: RefreshDatabase rolls back the settings rows each test writes
 * in setUp(), but not the auto-increment counter, so deep into a parallel
 * worker those rows reach the fixed id. The seeder then renames a real setting
 * to `captcha.site_key` and reads back its value instead of "default".
 *
 * @return array<string, mixed>
 */
function settingsSeedYaml(): array
{
    $yml = Yaml::parse(file_get_contents(base_path('tests/data/seed.yml')));

    $yml['settings']['data'][0]['id'] = (int) DB::table('settings')->max('id') + 1;

    return $yml;
}

test('seeder', function (): void {
    $yml = settingsSeedYaml();

    $databaseSvc = app(YamlDatabaseService::class);

    $databaseSvc->seedFromYaml($yml);

    $value = setting('captcha.site_key');
    expect($value)->toEqual('default');

    // Try updating the value now
    $yml['settings']['data'][0]['payload'] = '"changed"';

    // The value shouldn't change here
    $databaseSvc->seedFromYaml($yml);
    $value = setting('captcha.site_key');
    expect($value)->toEqual('default');

    // Now the value should change
    $yml['settings']['ignore_on_update'] = [];
    $databaseSvc->seedFromYaml($yml);
    $value = setting('captcha.site_key');
    expect($value)->toEqual('changed');
});

test('a failing seed row does not poison the surrounding transaction', function (): void {
    $databaseSvc = app(YamlDatabaseService::class);

    // Seed a row that is guaranteed to fail (unknown column). insertRow()
    // swallows the QueryException, but on PostgreSQL a failed statement aborts
    // the whole surrounding transaction. The write must be isolated in a
    // SAVEPOINT so later queries in the same (RefreshDatabase) transaction work.
    $databaseSvc->seedFromYaml([
        'airlines' => [
            'data' => [
                ['icao' => 'XAA', 'name' => 'Boom', 'this_column_does_not_exist' => 'boom'],
            ],
        ],
    ]);

    // Without the savepoint this throws "current transaction is aborted" on pgsql.
    $airline = Airline::factory()->create();

    expect($airline->exists)->toBeTrue();
});

test('seeding formats time and date columns to match their column type', function (): void {
    $flight = Flight::factory()->create();
    $transaction = JournalTransactionsFactory::new()->create();

    $databaseSvc = app(YamlDatabaseService::class);

    // A datetime input must be narrowed to the column's real type: `time`
    // columns store time-only and `date` columns date-only. Passing a full
    // datetime into a PostgreSQL `time`/`date` column otherwise errors.
    $databaseSvc->seedFromYaml([
        'flights' => [
            'ignore_if_exists' => false,
            'data'             => [
                [
                    'id'             => $flight->id,
                    'departure_time' => '2026-06-02 14:30:00',
                    'arrival_time'   => '2026-06-02 16:45:00',
                ],
            ],
        ],
        'journal_transactions' => [
            'ignore_if_exists' => false,
            'data'             => [
                ['id' => $transaction->id, 'post_date' => '2026-06-02 14:30:00'],
            ],
        ],
    ]);

    // Read raw values via the query builder to bypass model casts.
    expect(DB::table('flights')->where('id', $flight->id)->value('departure_time'))->toBe('14:30:00')
        ->and(DB::table('flights')->where('id', $flight->id)->value('arrival_time'))->toBe('16:45:00')
        ->and(DB::table('journal_transactions')->where('id', $transaction->id)->value('post_date'))->toBe('2026-06-02');
});

test('seedFromYaml surfaces query errors when ignore_errors is false', function (): void {
    $databaseSvc = app(YamlDatabaseService::class);

    // A bad row must propagate the QueryException in strict mode rather than
    // being silently swallowed. The write is still SAVEPOINT-isolated, so the
    // surrounding transaction stays usable.
    expect(fn () => $databaseSvc->seedFromYaml([
        'airlines' => [
            'data' => [
                ['icao' => 'XAA', 'name' => 'Boom', 'this_column_does_not_exist' => 'boom'],
            ],
        ],
    ], ignore_errors: false))->toThrow(QueryException::class);
});

test('seeding settings does not depend on where the id counter is', function (): void {
    // A worker that has run enough tests: a real setting already holds the
    // id written in seed.yml.
    $fixedId = Yaml::parse(file_get_contents(base_path('tests/data/seed.yml')))['settings']['data'][0]['id'];

    if (DB::table('settings')->where('id', $fixedId)->doesntExist()) {
        DB::table('settings')
            ->where(['group' => 'airports', 'name' => 'default_100ll_fuel_cost'])
            ->update(['id' => $fixedId]);
    }

    app(YamlDatabaseService::class)->seedFromYaml(settingsSeedYaml());

    expect(setting('captcha.site_key'))->toEqual('default')
        ->and(setting('airports.default_100ll_fuel_cost'))->toEqual(0.9);
});

test('seeder value ignore value', function (): void {
    $yml = settingsSeedYaml();

    $databaseSvc = app(YamlDatabaseService::class);

    $databaseSvc->seedFromYaml($yml);

    $value = setting('captcha.site_key');
    expect($value)->toEqual('default');

    // Try updating the value now
    $yml['settings']['data'][0]['payload'] = '"changed"';

    // The value shouldn't change here
    $databaseSvc->seedFromYaml($yml);
    $value = setting('captcha.site_key');
    expect($value)->toEqual('default');
});

test('seeder dont ignore value', function (): void {
    $yml = settingsSeedYaml();

    $yml['settings']['ignore_on_update'] = [];

    $databaseSvc = app(YamlDatabaseService::class);

    $databaseSvc->seedFromYaml($yml);

    $value = setting('captcha.site_key');
    expect($value)->toEqual('default');

    // Change the value
    $yml['settings']['data'][0]['payload'] = '"changed"';

    // Now the value should change
    $databaseSvc->seedFromYaml($yml);
    $value = setting('captcha.site_key');
    expect($value)->toEqual('changed');
});
