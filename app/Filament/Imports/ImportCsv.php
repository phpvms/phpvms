<?php

declare(strict_types=1);

namespace App\Filament\Imports;

use App\Features\Addons\Support\TimeLimit;
use Filament\Actions\Imports\Exceptions\RowImportFailedException;
use Filament\Actions\Imports\Jobs\ImportCsv as FilamentImportCsv;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Override;

/**
 * Filament's chunk job. With "delete existing first" the whole file is one job
 * and one transaction: a single wrong row leaves the data as it was.
 */
class ImportCsv extends FilamentImportCsv
{
    /** Line of the file being read; the header is line 1. */
    private int $line = 1;

    public int $timeout = 3600;

    #[Override]
    public function handle(): void
    {
        // One import job at a time, held past the commit, so that two of them
        // cannot create the same airline or subfleet.
        Cache::lock('csv-import', $this->timeout)->block(600, function (): void {
            Importer::isReplacing($this->options) ? $this->replace() : parent::handle();
        });
    }

    private function replace(): void
    {
        app(TimeLimit::class)->lift();

        /** @var class-string<Importer> $importer */
        $importer = $this->import->importer;
        $afterCommit = null;

        try {
            DB::transaction(function () use ($importer, &$afterCommit): void {
                $import = $this->import::query()->lockForUpdate()->find($this->import->getKey());

                // Rows already counted means an earlier attempt committed:
                // deleting again would remove what it imported.
                if ($this->batch()?->cancelled() || $import === null || $import->processed_rows > 0) {
                    return;
                }

                $afterCommit = $importer::deleteExisting($this->options['deletePrevious']);

                parent::handle();

                if ($this->failedRows !== []) {
                    throw new RowImportFailedException('Rows rejected');
                }
            });
        } catch (RowImportFailedException) {
            // The rollback took the failed rows with it.
            $this->import->failedRows()->createMany($this->failedRows);
            $this->import::query()->whereKey($this->import->getKey())
                ->update(['processed_rows' => $this->import->total_rows, 'successful_rows' => 0]);

            return;
        } finally {
            $importer::$previousIds = [];
        }

        $afterCommit?->__invoke();
    }

    /** Called once for each row, before it is imported. */
    #[Override]
    protected function utf8Encode(mixed $value): mixed
    {
        if (is_array($value)) {
            $this->line++;
        }

        return parent::utf8Encode($value);
    }

    #[Override]
    protected function logFailedRow(array $data, ?string $validationError = null): void
    {
        // Only a delete-first job holds the whole file, so only it knows the line.
        $error = $validationError ?? __('filament.import_errors.unexpected');

        parent::logFailedRow($data, Importer::isReplacing($this->options)
            ? __('filament.import_errors.line', ['line' => $this->line, 'error' => $error])
            : $error);
    }
}
