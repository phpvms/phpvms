<?php

namespace App\Filament\Resources\Subfleets\RelationManagers;

use App\Enums\ImportExportType;
use App\Filament\Actions\ExportAction as OldExportAction;
use App\Filament\Actions\ImportAction as OldImportAction;
use App\Filament\Exports\AircraftExporter;
use App\Filament\Imports\AircraftImporter;
use App\Filament\Resources\Subfleets\Resources\Aircraft\AircraftResource;
use App\Filament\Resources\Subfleets\Resources\Aircraft\Tables\AircraftTable;
use App\Models\Subfleet;
use Filafly\Icons\Phosphor\Enums\Phosphor;
use Filament\Actions\CreateAction;
use Filament\Actions\ExportAction;
use Filament\Actions\ImportAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Override;

class AircraftRelationManager extends RelationManager
{
    protected static string $relationship = 'aircraft';

    protected static ?string $relatedResource = AircraftResource::class;

    /** The relationship name stays `aircraft` for routes and the tab; only the query changes. */
    #[Override]
    public function getRelationship(): HasMany
    {
        /** @var Subfleet $subfleet */
        $subfleet = $this->getOwnerRecord();

        return $subfleet->allAircraft();
    }

    public function table(Table $table): Table
    {
        return AircraftTable::configure($table)
            ->headerActions([
                OldExportAction::make('old-export')
                    ->arguments([
                        'resourceTitle' => 'aircraft',
                        'exportType'    => ImportExportType::AIRCRAFT,
                    ]),

                OldImportAction::make('old-import')
                    ->arguments([
                        'resourceTitle' => 'aircraft',
                        'importType'    => ImportExportType::AIRCRAFT,
                    ]),

                ImportAction::make('import')
                    ->visible(config('phpvms.use_queued_filament_imports'))
                    ->importer(AircraftImporter::class),

                ExportAction::make('export')
                    ->visible(config('phpvms.use_queued_filament_imports'))
                    ->exporter(AircraftExporter::class),

                CreateAction::make()
                    ->icon(Phosphor::PlusCircleLight),
            ]);
    }

    #[Override]
    protected static function getModelLabel(): string
    {
        return __('common.aircraft');
    }
}
