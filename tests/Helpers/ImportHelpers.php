<?php

declare(strict_types=1);

use App\Filament\Imports\ImportCsv;
use App\Models\User;
use Filament\Actions\Exports\Models\Export;
use Filament\Actions\Imports\Models\Import;
use Illuminate\Database\Eloquent\Model;
use League\Csv\Reader;
use League\Csv\Writer;

/**
 * Imports a CSV file the way the import button does: columns matched by their
 * headers, then the job that the queue runs.
 *
 * @param  array<string, mixed>                                    $options
 * @return array{success: list<bool>, errors: array<int, ?string>}
 */
function importCsv(string $importer, string $path, array $options = [], int $attempts = 1): array
{
    $csv = Reader::from($path);
    $csv->setHeaderOffset(0);

    $headers = $csv->getHeader();
    $rows = iterator_to_array($csv->getRecords(), false);

    $columnMap = [];
    foreach ($importer::getColumns() as $column) {
        $columnMap[$column->getName()] = collect($headers)
            ->first(fn (string $header): bool => in_array(strtolower($header), $column->getGuesses(), true));
    }

    $import = new Import();
    $import->user()->associate(User::factory()->create());
    $import->file_name = basename($path);
    $import->file_path = $path;
    $import->importer = $importer;
    $import->total_rows = count($rows);
    $import->save();

    while ($attempts-- > 0) {
        new ImportCsv($import->refresh(), $rows, $columnMap, $options)->handle();
    }

    return [
        'success' => array_fill(0, $import->refresh()->successful_rows, true),
        'errors'  => $import->failedRows()->pluck('validation_error')->all(),
    ];
}

/**
 * Writes the records the way the export button does, headers included.
 *
 * @param iterable<Model> $records
 */
function exportCsv(string $exporter, iterable $records): string
{
    $columns = [];
    foreach ($exporter::getColumns() as $column) {
        $columns[$column->getName()] = $column->getLabel();
    }

    $export = new $exporter(new Export(), $columns, []);

    $csv = Writer::fromString();
    $csv->insertOne(array_values($columns));
    foreach ($records as $record) {
        $csv->insertOne($export($record));
    }

    $path = tempnam(sys_get_temp_dir(), 'export');
    file_put_contents($path, $csv->toString());

    return $path;
}
