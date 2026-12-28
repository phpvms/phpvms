<?php

declare(strict_types=1);

namespace App\Filament\Actions;

use App\Filament\Imports\ImportCsv;
use App\Filament\Imports\Importer;
use Filafly\Icons\Phosphor\Enums\Phosphor;
use Filament\Actions\ImportAction as FilamentImportAction;
use Override;

class ImportAction extends FilamentImportAction
{
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->label(__('filament.import_from_csv'));
        $this->modalHeading(__('filament.import_from_csv'));
        $this->icon(Phosphor::FileArrowUpLight);
        $this->groupedIcon(Phosphor::FileArrowUpLight);

        $this->job(ImportCsv::class);

        // "Delete existing first" is all or nothing, so the file is one job.
        $this->chunkSize(fn (array $data): int => Importer::isReplacing($data) ? PHP_INT_MAX : 100);
    }
}
