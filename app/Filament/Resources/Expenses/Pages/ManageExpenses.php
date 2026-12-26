<?php

declare(strict_types=1);

namespace App\Filament\Resources\Expenses\Pages;

use App\Filament\Actions\ExportAction;
use App\Filament\Actions\ImportAction;
use App\Filament\Exports\ExpenseExporter;
use App\Filament\Imports\ExpenseImporter;
use App\Filament\Resources\Expenses\ExpenseResource;
use Filafly\Icons\Phosphor\Enums\Phosphor;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Override;

class ManageExpenses extends ManageRecords
{
    protected static string $resource = ExpenseResource::class;

    #[Override]
    protected function getHeaderActions(): array
    {
        return [
            ImportAction::make('import')
                ->importer(ExpenseImporter::class),

            ExportAction::make('export')
                ->exporter(ExpenseExporter::class),

            CreateAction::make()
                ->icon(Phosphor::PlusCircleLight),
        ];
    }
}
