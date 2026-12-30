<?php

namespace App\Filament\Exports;

use App\Models\Airport;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Number;
use Override;

class AirportExporter extends Exporter
{
    protected static ?string $model = Airport::class;

    #[Override]
    public static function modifyQuery(Builder $query): Builder
    {
        return $query->with('airlines');
    }

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('iata'),
            ExportColumn::make('icao'),
            ExportColumn::make('name'),
            ExportColumn::make('location'),
            ExportColumn::make('region'),
            ExportColumn::make('country'),
            ExportColumn::make('timezone'),
            ExportColumn::make('hub'),
            ExportColumn::make('airlines')
                ->state(fn (Airport $record): string => $record->loadMissing('airlines')->airlines->pluck('icao')->sort()->implode(';')),
            ExportColumn::make('notes'),
            ExportColumn::make('lat'),
            ExportColumn::make('lon'),
            ExportColumn::make('elevation'),
            ExportColumn::make('ground_handling_cost'),
            ExportColumn::make('fuel_100ll_cost'),
            ExportColumn::make('fuel_jeta_cost'),
            ExportColumn::make('fuel_mogas_cost'),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = trans_choice('filament.export_completed', $export->successful_rows, ['record' => __('filament.csv_records.airport'), 'count' => Number::format($export->successful_rows)]);

        if (($failedRowsCount = $export->getFailedRowsCount()) !== 0) {
            $body .= ' '.trans_choice('filament.export_failed_rows', $failedRowsCount, ['count' => Number::format($failedRowsCount)]);
        }

        return $body;
    }
}
