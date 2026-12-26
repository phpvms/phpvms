<?php

namespace App\Filament\Exports;

use App\Models\Fare;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Support\Number;

class FareExporter extends Exporter
{
    protected static ?string $model = Fare::class;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('code'),
            ExportColumn::make('name'),
            ExportColumn::make('price'),
            ExportColumn::make('base_price'),
            ExportColumn::make('per_nm'),
            ExportColumn::make('multiplier'),
            ExportColumn::make('cost'),
            ExportColumn::make('capacity'),
            ExportColumn::make('type'),
            ExportColumn::make('notes'),
            // As 0/1: false would be written blank.
            ExportColumn::make('active')
                ->formatStateUsing(fn (mixed $state): int => (int) $state),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = trans_choice('filament.export_completed', $export->successful_rows, ['record' => __('filament.csv_records.fare'), 'count' => Number::format($export->successful_rows)]);

        if (($failedRowsCount = $export->getFailedRowsCount()) !== 0) {
            $body .= ' '.trans_choice('filament.export_failed_rows', $failedRowsCount, ['count' => Number::format($failedRowsCount)]);
        }

        return $body;
    }
}
