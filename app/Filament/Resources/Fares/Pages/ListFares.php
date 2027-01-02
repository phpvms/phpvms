<?php

namespace App\Filament\Resources\Fares\Pages;

use App\Filament\Actions\ExportAction;
use App\Filament\Actions\ImportAction;
use App\Filament\Exports\FareExporter;
use App\Filament\Imports\FareImporter;
use App\Filament\Resources\Fares\FareResource;
use App\Models\Flight;
use Filafly\Icons\Phosphor\Enums\Phosphor;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Support\Enums\Width;
use Illuminate\Database\Eloquent\Builder;
use Override;

class ListFares extends ListRecords
{
    protected static string $resource = FareResource::class;

    #[Override]
    protected function getHeaderActions(): array
    {
        return [
            ImportAction::make('import')
                ->importer(FareImporter::class),

            ExportAction::make('export')
                ->exporter(FareExporter::class),

            CreateAction::make()
                ->icon(Phosphor::PlusCircleLight),

            Action::make('probe')
                ->label(__('filament.fare_probe'))
                ->icon(Phosphor::CalculatorLight)
                ->color('gray')
                ->modalHeading(__('filament.fare_probe'))
                ->modalDescription(__('filament.fare_probe_description'))
                ->modalWidth(Width::FourExtraLarge)
                ->modalSubmitAction(false)
                ->modalCancelActionLabel(__('common.close'))
                ->schema([
                    Select::make('flight_id')
                        ->label(trans_choice('common.flight', 1))
                        ->searchable()
                        ->live()
                        ->getSearchResultsUsing(fn (string $search): array => Flight::query()
                            ->where(fn (Builder $query) => $query
                                ->where('flight_number', 'like', "%{$search}%")
                                ->orWhere('dpt_airport_id', 'like', "%{$search}%")
                                ->orWhere('arr_airport_id', 'like', "%{$search}%")
                                ->orWhereRelation('dpt_airport', 'icao', 'like', "%{$search}%")
                                ->orWhereRelation('arr_airport', 'icao', 'like', "%{$search}%"))
                            ->with(['dpt_airport:id,icao', 'arr_airport:id,icao'])
                            ->limit(25)
                            ->get()
                            ->mapWithKeys(fn (Flight $flight): array => [
                                $flight->id => $flight->ident.' · '.($flight->dpt_airport->icao ?? $flight->dpt_airport_id).' → '.($flight->arr_airport->icao ?? $flight->arr_airport_id),
                            ])
                            ->all()),

                    View::make('filament.fares.probe-results')
                        ->viewData(fn (Get $get): array => [
                            'flight' => $this->probedFlight($get('flight_id')),
                        ]),
                ]),
        ];
    }

    private function probedFlight(?string $id): ?Flight
    {
        $flight = filled($id) ? Flight::query()->with(['fares', 'airline'])->whereKey($id)->first() : null;

        return $flight?->setRelation('subfleets', $flight->configuredSubfleets(['fares']));
    }
}
