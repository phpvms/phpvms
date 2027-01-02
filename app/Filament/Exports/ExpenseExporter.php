<?php

namespace App\Filament\Exports;

use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\Expense;
use App\Models\Subfleet;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Number;
use Override;

class ExpenseExporter extends Exporter
{
    protected static ?string $model = Expense::class;

    #[Override]
    public static function modifyQuery(Builder $query): Builder
    {
        return $query->with(['airline', 'ref_model']);
    }

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('airline.icao'),
            ExportColumn::make('name'),
            ExportColumn::make('amount'),
            ExportColumn::make('type'),
            ExportColumn::make('charged_per'),
            ExportColumn::make('flight_type')
                ->state(fn (Expense $record): ?string => $record->flight_type?->pluck('value')->implode(',')),
            // As 0/1: a false from the database would be written blank, which the import refuses.
            ExportColumn::make('charge_to_user')
                ->formatStateUsing(fn (mixed $state): int => (int) $state),
            ExportColumn::make('multiplier')
                ->formatStateUsing(fn (mixed $state): int => (int) $state),
            ExportColumn::make('active')
                ->formatStateUsing(fn (mixed $state): int => (int) $state),

            ExportColumn::make('ref_model_type')
                ->formatStateUsing(fn (Expense $record): string => $record->ref_model ? $record->ref_model_type : ''),

            ExportColumn::make('ref_model_id')
                ->formatStateUsing(function (Expense $record): string {
                    if ($record->ref_model instanceof Aircraft) {
                        return $record->ref_model->registration;
                    }

                    if ($record->ref_model instanceof Airport) {
                        return $record->ref_model->icao;
                    }

                    if ($record->ref_model instanceof Subfleet) {
                        return $record->ref_model->type;
                    }

                    return '';
                }),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = trans_choice('filament.export_completed', $export->successful_rows, ['record' => __('filament.csv_records.expense'), 'count' => Number::format($export->successful_rows)]);

        if (($failedRowsCount = $export->getFailedRowsCount()) !== 0) {
            $body .= ' '.trans_choice('filament.export_failed_rows', $failedRowsCount, ['count' => Number::format($failedRowsCount)]);
        }

        return $body;
    }
}
