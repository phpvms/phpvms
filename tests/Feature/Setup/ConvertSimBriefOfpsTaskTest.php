<?php

declare(strict_types=1);

use App\Features\Setup\Actions\RunPostUpgradeTasks;
use App\Features\Setup\Enums\PostUpgradeStatus;
use App\Features\Setup\PostUpgrade\ConvertSimBriefOfps;
use App\Features\Setup\PostUpgrade\SimBriefXmlToJson;
use App\Features\Setup\Support\PostUpgradeTaskState;
use App\Models\SimBrief;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * A row as 7.x left it: the OFP in ofp_xml, no JSON file.
 */
function legacySimbriefRow(string $id, string $xml): void
{
    if (!Schema::hasColumn('simbrief', 'ofp_xml')) {
        Schema::table('simbrief', fn (Blueprint $table) => $table->longText('ofp_xml')->nullable());
    }

    DB::table('simbrief')->insert([
        'id'            => $id,
        'user_id'       => 1,
        'ofp_xml'       => $xml,
        'ofp_json_path' => null,
        'created_at'    => now(),
        'updated_at'    => now(),
    ]);
}

function legacyOfpXml(): string
{
    return simbriefOfpXml(json_decode(readDataFile('simbrief/briefing.json'), true, flags: JSON_THROW_ON_ERROR));
}

beforeEach(function (): void {
    Storage::fake();
});

// MySQL and MariaDB commit on DDL, so the next test must migrate again.
afterEach(function (): void {
    if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
        RefreshDatabaseState::$migrated = false;
    }
});

test('converts a 7.x OFP into the JSON file 8.x reads and removes the XML', function (): void {
    $xml = legacyOfpXml();
    legacySimbriefRow('1784000000_AAAAAAAAAA', $xml);

    app(RunPostUpgradeTasks::class)->handle();

    $simbrief = SimBrief::findOrFail('1784000000_AAAAAAAAAA');
    expect($simbrief->ofp_json_path)->toBe('simbrief/1784000000_AAAAAAAAAA.json')
        ->and($simbrief->ofp->general->flight_number)->toBe('112')
        ->and($simbrief->ofp->times->est_time_enroute)->toBe('00:37:06')
        ->and($simbrief->files)->not->toBeEmpty()
        ->and($simbrief->xml->params->units)->toBe('kgs')
        ->and(Schema::hasColumn('simbrief', 'ofp_xml'))->toBeFalse()
        ->and(app(RunPostUpgradeTasks::class)->status(ConvertSimBriefOfps::KEY))->toBe(PostUpgradeStatus::Done);
});

test('converts a 2020 OFP that predates fields 8.x requires', function (): void {
    legacySimbriefRow('1585313544_AAAAAAAAAA', readDataFile('simbrief/briefing.xml'));

    app(RunPostUpgradeTasks::class)->handle();

    $simbrief = SimBrief::findOrFail('1585313544_AAAAAAAAAA');
    expect($simbrief->ofp_json_path)->toBe('simbrief/1585313544_AAAAAAAAAA.json')
        ->and($simbrief->ofp->params->units)->toBe('lbs');
});

test('skips an OFP that will not convert in the same run and converts the rest', function (): void {
    app()->bind(ConvertSimBriefOfps::class, fn (): ConvertSimBriefOfps => new ConvertSimBriefOfps(app(PostUpgradeTaskState::class), new SimBriefXmlToJson(), chunkSize: 2));
    legacySimbriefRow('a', legacyOfpXml());
    legacySimbriefRow('b', '<OFP><params>');
    legacySimbriefRow('c', legacyOfpXml());

    app(RunPostUpgradeTasks::class)->handle();

    $data = app(ConvertSimBriefOfps::class)->load();
    expect(DB::table('simbrief')->whereNotNull('ofp_json_path')->orderBy('id')->pluck('id')->all())->toBe(['a', 'c'])
        ->and($data['skipped'])->toBe(['b'])
        ->and(app(ConvertSimBriefOfps::class)->progress())->toBe(['done' => 3, 'total' => 3])
        ->and(DB::table('simbrief')->where('id', 'b')->value('ofp_xml'))->toBe('<OFP><params>')
        ->and(app(RunPostUpgradeTasks::class)->status(ConvertSimBriefOfps::KEY))->toBe(PostUpgradeStatus::Done);
});

test('an OFP 8.x could not read is skipped, not linked', function (): void {
    $ofp = json_decode(readDataFile('simbrief/briefing.json'), true, flags: JSON_THROW_ON_ERROR);
    $ofp['params']['units'] = ['unit' => 'kgs'];
    legacySimbriefRow('nogeneral', simbriefOfpXml($ofp));

    app(RunPostUpgradeTasks::class)->handle();

    expect(DB::table('simbrief')->where('id', 'nogeneral')->value('ofp_json_path'))->toBeNull()
        ->and(Storage::exists('simbrief/nogeneral.json'))->toBeFalse()
        ->and(app(ConvertSimBriefOfps::class)->load()['skipped'])->toBe(['nogeneral']);
});

test('a site with no 7.x OFPs has nothing to convert', function (): void {
    SimBrief::factory()->create(['user_id' => 1, 'ofp_json_path' => null]);

    expect(app(ConvertSimBriefOfps::class)->pending())->toBeFalse();
});

test('drops the 7.x XML only once the JSON file reads back', function (): void {
    $xml = legacyOfpXml();
    legacySimbriefRow('readback', $xml);
    $disk = Storage::getFacadeRoot();
    Storage::shouldReceive('put')->once()->andReturn(true);
    Storage::shouldReceive('get')->once()->andReturn(null);

    expect(fn () => app(ConvertSimBriefOfps::class)->run())->toThrow(RuntimeException::class)
        ->and(DB::table('simbrief')->where('id', 'readback')->value('ofp_xml'))->toBe($xml);

    Storage::swap($disk);
    app(ConvertSimBriefOfps::class)->run();

    expect(Schema::hasColumn('simbrief', 'ofp_xml'))->toBeFalse();
});

test('a fresh install has neither XML column', function (): void {
    expect(Schema::hasColumn('simbrief', 'ofp_xml'))->toBeFalse()
        ->and(Schema::hasColumn('simbrief', 'acars_xml'))->toBeFalse();
});

test('rebuilds simbrief only when the XML column goes', function (): void {
    legacySimbriefRow('b', '<OFP><params>');
    DB::enableQueryLog();
    $optimized = fn (): int => collect(DB::getQueryLog())->filter(fn (array $query): bool => str_starts_with($query['query'], 'OPTIMIZE'))->count();

    app(ConvertSimBriefOfps::class)->run();
    expect($optimized())->toBe(0);

    DB::table('simbrief')->delete();
    ConvertSimBriefOfps::dropUnusedXml();
    expect($optimized())->toBe(1);
})->skip(fn (): bool => !in_array(DB::getDriverName(), ['mysql', 'mariadb'], true), 'MySQL/MariaDB only');
