<?php

namespace App\Filament\Resources\Subfleets\Pages;

use App\Filament\Actions\Drawer;
use App\Filament\Actions\ExportAction;
use App\Filament\Actions\ImportAction;
use App\Filament\Exports\AircraftExporter;
use App\Filament\Exports\SubfleetExporter;
use App\Filament\Imports\SubfleetImporter;
use App\Filament\Resources\Subfleets\Schemas\SubfleetForm;
use App\Filament\Resources\Subfleets\SubfleetResource;
use App\Models\Aircraft;
use App\Models\Subfleet;
use Filafly\Icons\Phosphor\Enums\Phosphor;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Override;

class ListSubfleets extends ListRecords
{
    protected static string $resource = SubfleetResource::class;

    #[Override]
    protected function getHeaderActions(): array
    {
        return [
            ImportAction::make('import')
                ->importer(SubfleetImporter::class),

            ExportAction::make('export')
                ->exporter(SubfleetExporter::class),

            ExportAction::make('exportAllAircraft')
                ->label(__('filament.export_all_aircraft'))
                ->modalHeading(__('filament.export_all_aircraft'))
                ->exporter(AircraftExporter::class)
                ->authorize(fn (): bool => Gate::allows('viewAny', Aircraft::class))
                // Without this the action would export the subfleet table.
                ->modifyQueryUsing(fn (): Builder => AircraftExporter::modifyQuery(Aircraft::query())),

            Drawer::configure(
                CreateAction::make()
                    ->modal()
                    ->createAnother(false)
                    ->icon(Phosphor::PlusCircleLight)
                    ->successRedirectUrl(fn (Subfleet $record): string => SubfleetResource::getUrl('edit', ['record' => $record])),
                SubfleetForm::createFields(),
            ),
        ];
    }
}
