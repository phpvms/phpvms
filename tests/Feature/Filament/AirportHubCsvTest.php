<?php

declare(strict_types=1);

use App\Filament\Exports\AirportExporter;
use App\Filament\Imports\AirportImporter;
use App\Models\Airline;
use App\Models\Airport;
use Illuminate\Support\Facades\DB;

function airportsCsv(string $header, string $row): string
{
    $path = tempnam(sys_get_temp_dir(), 'airports');
    file_put_contents($path, "icao,name,lat,lon,{$header}\nKORD,Chicago,41.9,-87.9,{$row}\n");

    return $path;
}

beforeEach(function (): void {
    [$this->dlh, $this->cfg] = [Airline::factory()->create(['icao' => 'DLH']), Airline::factory()->create(['icao' => 'CFG'])];
    $this->hub = Airport::factory()->create(['id' => 'KORD', 'icao' => 'KORD', 'hub' => true, 'country' => 'us']);
    $this->hub->airlines()->attach([$this->dlh->id, $this->cfg->id]);
    $this->codes = fn (): array => Airport::find('KORD')->airlines()->orderBy('icao')->pluck('icao')->all();
});

it('restores the links from its own export', function (array $options): void {
    $file = exportCsv(AirportExporter::class, Airport::all());
    expect(file_get_contents($file))->toContain('CFG;DLH');
    $this->hub->airlines()->detach();

    expect(importCsv(AirportImporter::class, $file, $options)['errors'])->toBe([])
        ->and(($this->codes)())->toBe(['CFG', 'DLH']);
})->with(['update' => [[]], 'delete existing' => [['deletePrevious' => true]]]);

it('replaces, clears or keeps the links', function (string $header, string $row, array $expected): void {
    expect(importCsv(AirportImporter::class, airportsCsv($header, $row))['errors'])->toBe([])
        ->and(($this->codes)())->toBe($expected);
})->with([
    'replaces'       => ['hub,airlines', '1, dlh ;', ['DLH']],
    'empty clears'   => ['hub,airlines', '1,', []],
    'missing column' => ['hub', '1', ['CFG', 'DLH']],
    'hub off'        => ['hub,airlines', '0,', []],
]);

it('refuses a bad row and changes nothing', function (string $row, string $message): void {
    expect(importCsv(AirportImporter::class, airportsCsv('hub,airlines', $row))['errors'][0])->toContain($message)
        ->and(($this->codes)())->toBe(['CFG', 'DLH'])
        ->and(Airline::where('icao', 'ZZZ')->exists())->toBeFalse();
})->with([
    'unknown airline' => ['1,DLH;ZZZ', 'Unknown airline "ZZZ"'],
    'not a hub'       => ['0,DLH', 'Only a hub can have airlines'],
]);

it('leaves no links behind when existing airports are deleted', function (): void {
    importCsv(AirportImporter::class, airportsCsv('hub', '1'), ['deletePrevious' => true]);

    expect(DB::table('airline_hub')->count())->toBe(0);
});
