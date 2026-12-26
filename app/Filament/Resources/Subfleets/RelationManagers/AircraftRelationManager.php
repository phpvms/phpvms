<?php

namespace App\Filament\Resources\Subfleets\RelationManagers;

use App\Filament\Actions\ExportAction;
use App\Filament\Actions\ImportAction;
use App\Filament\Exports\AircraftExporter;
use App\Filament\Imports\AircraftImporter;
use App\Filament\Resources\Subfleets\Resources\Aircraft\AircraftResource;
use App\Filament\Resources\Subfleets\Resources\Aircraft\Tables\AircraftTable;
use App\Models\Subfleet;
use Filafly\Icons\Phosphor\Enums\Phosphor;
use Filament\Actions\CreateAction;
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
                ImportAction::make('import')
                    ->importer(AircraftImporter::class),

                ExportAction::make('export')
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
