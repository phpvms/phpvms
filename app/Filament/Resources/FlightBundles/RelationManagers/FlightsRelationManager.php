<?php

declare(strict_types=1);

namespace App\Filament\Resources\FlightBundles\RelationManagers;

use App\Filament\Actions\ExportAction;
use App\Filament\Actions\ImportAction;
use App\Filament\Exports\FlightExporter;
use App\Filament\Imports\FlightImporter;
use App\Filament\Resources\FlightBundles\Resources\Flight\FlightResource;
use App\Filament\Resources\FlightBundles\Resources\Flight\Tables\FlightsTable;
use Filafly\Icons\Phosphor\Enums\Phosphor;
use Filament\Actions\CreateAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Override;

class FlightsRelationManager extends RelationManager
{
    protected static string $relationship = 'flights';

    protected static ?string $relatedResource = FlightResource::class;

    public function table(Table $table): Table
    {
        return FlightsTable::configure($table)
            ->headerActions([
                ImportAction::make('import')
                    ->importer(FlightImporter::class),

                ExportAction::make('export')
                    ->exporter(FlightExporter::class),

                CreateAction::make()
                    ->icon(Phosphor::PlusCircleLight),
            ]);
    }

    #[Override]
    protected static function getModelLabel(): string
    {
        return trans_choice('common.flight', 1);
    }
}
