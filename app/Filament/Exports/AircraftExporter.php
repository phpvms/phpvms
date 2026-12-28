<?php

namespace App\Filament\Exports;

use App\Models\Aircraft;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Support\Number;

class AircraftExporter extends Exporter
{
    protected static ?string $model = Aircraft::class;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('subfleet.type'),
            ExportColumn::make('icao'),
            ExportColumn::make('iata'),
            ExportColumn::make('airport.icao')
                ->label('airport_id'),
            ExportColumn::make('hub.icao')
                ->label('hub_id'),
            ExportColumn::make('landing_time'),
            ExportColumn::make('name'),
            ExportColumn::make('registration'),
            ExportColumn::make('fin'),
            ExportColumn::make('hex_code'),
            ExportColumn::make('selcal'),
            ExportColumn::make('dow'),
            ExportColumn::make('mtow'),
            ExportColumn::make('mlw'),
            ExportColumn::make('zfw'),
            ExportColumn::make('simbrief_type'),
            ExportColumn::make('fuel_onboard'),
            ExportColumn::make('flight_time'),
            ExportColumn::make('status'),
            ExportColumn::make('state'),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = trans_choice('filament.export_completed', $export->successful_rows, ['record' => __('filament.csv_records.aircraft'), 'count' => Number::format($export->successful_rows)]);

        if (($failedRowsCount = $export->getFailedRowsCount()) !== 0) {
            $body .= ' '.trans_choice('filament.export_failed_rows', $failedRowsCount, ['count' => Number::format($failedRowsCount)]);
        }

        return $body;
    }
}
