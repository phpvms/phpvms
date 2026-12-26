<?php

namespace App\Filament\Imports;

use App\Enums\FareType;
use App\Models\Fare;
use Filament\Actions\Imports\ImportColumn;
use Illuminate\Validation\Rule;
use Override;

/**
 * @property Fare $record
 */
class FareImporter extends Importer
{
    protected static ?string $model = Fare::class;

    protected static ?string $naturalKey = 'code';

    public static function getColumns(): array
    {
        return [
            ImportColumn::make('code')
                ->requiredMapping()
                ->rules(['required']),
            ImportColumn::make('name')
                ->requiredMapping()
                ->rules(['required']),
            ImportColumn::make('price')
                ->numeric()
                ->rules(['nullable', 'numeric']),
            ImportColumn::make('base_price')
                ->numeric()
                ->rules(['nullable', 'numeric']),
            ImportColumn::make('per_nm')
                ->numeric()
                ->rules(['nullable', 'numeric']),
            ImportColumn::make('multiplier')
                ->numeric()
                ->rules(['nullable', 'numeric']),
            ImportColumn::make('cost')
                ->numeric()
                ->rules(['nullable', 'numeric']),
            ImportColumn::make('capacity')
                ->numeric()
                ->rules(['nullable', 'integer']),
            ImportColumn::make('type')
                ->requiredMapping()
                ->numeric()
                ->rules(['required', 'integer', Rule::enum(FareType::class)]),
            ImportColumn::make('notes'),
            ImportColumn::make('active')
                ->requiredMapping()
                ->boolean()
                // Older exports wrote false as a blank cell.
                ->rules(['nullable', 'boolean'])
                ->fillRecordUsing(fn (Fare $record, ?bool $state): bool => $record->active = (bool) $state),
        ];
    }

    #[Override]
    public function resolveRecord(): Fare
    {
        return $this->findOrNew([
            'code' => $this->data['code'] ?? null,
        ]);
    }
}
