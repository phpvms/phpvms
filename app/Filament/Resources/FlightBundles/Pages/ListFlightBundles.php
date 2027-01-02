<?php

declare(strict_types=1);

namespace App\Filament\Resources\FlightBundles\Pages;

use App\Filament\Actions\Drawer;
use App\Filament\Actions\ExportAction;
use App\Filament\Exports\FlightExporter;
use App\Filament\Resources\FlightBundles\FlightBundleResource;
use App\Filament\Resources\FlightBundles\Schemas\FlightBundleForm;
use App\Models\Flight;
use Filafly\Icons\Phosphor\Enums\Phosphor;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Override;

class ListFlightBundles extends ListRecords
{
    protected static string $resource = FlightBundleResource::class;

    /** Set by the tours page, whose create drawer presets the type instead. */
    protected static bool $forTours = false;

    #[Override]
    protected function getHeaderActions(): array
    {
        return [
            ExportAction::make('exportAllFlights')
                ->label(__('filament.export_all_flights'))
                ->modalHeading(__('filament.export_all_flights'))
                ->exporter(FlightExporter::class)
                ->visible(!static::$forTours)
                ->authorize(fn (): bool => Gate::allows('viewAny', Flight::class))
                // Without this the action would export the bundle table.
                ->modifyQueryUsing(fn (): Builder => FlightExporter::modifyQuery(Flight::query())),

            Drawer::configure(
                CreateAction::make()
                    ->modal()
                    ->icon(Phosphor::PlusCircleLight)
                    ->mutateDataUsing(function (array $data): array {
                        $data['created_by'] = auth()->id();

                        return $data;
                    }),
                FlightBundleForm::fields(static::$forTours, withFleet: true),
            ),
        ];
    }
}
