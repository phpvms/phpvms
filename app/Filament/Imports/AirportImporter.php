<?php

namespace App\Filament\Imports;

use App\Models\Airport;
use App\Support\Countries;
use Closure;
use Filament\Actions\Imports\ImportColumn;
use Override;

/**
 * @property Airport $record
 */
class AirportImporter extends Importer
{
    protected static ?string $model = Airport::class;

    public static function getColumns(): array
    {
        return [
            ImportColumn::make('iata'),
            ImportColumn::make('icao')
                ->fillRecordUsing(function (Airport $record, string $state): void {
                    $record->icao = $state;
                })
                ->requiredMapping()
                ->rules(['required', 'max:4']),
            ImportColumn::make('name')
                ->requiredMapping()
                ->rules(['required']),
            ImportColumn::make('location'),
            ImportColumn::make('region'),
            ImportColumn::make('country')
                // Old exports hold names. Unknown text stays as it is, for the rule to refuse.
                ->castStateUsing(fn (?string $state): ?string => blank($state) ? null : Countries::codeFor($state) ?? $state)
                ->rules(['nullable', function (string $attribute, mixed $value, Closure $fail): void {
                    if (Countries::codeFor((string) $value) === null) {
                        $fail("Unknown country \"{$value}\": use a two-letter code or the country name.");
                    }
                }]),
            ImportColumn::make('timezone'),
            ImportColumn::make('hub')
                ->fillRecordUsing(function (Airport $record, ?bool $state): void {
                    $record->hub = (bool) $state;
                })
                ->boolean()
                ->rules(['nullable', 'boolean']),
            ImportColumn::make('notes'),
            ImportColumn::make('lat')
                ->requiredMapping()
                ->numeric()
                ->rules(['required', 'numeric']),
            ImportColumn::make('lon')
                ->requiredMapping()
                ->numeric()
                ->rules(['required', 'numeric']),
            ImportColumn::make('elevation')
                ->integer()
                ->rules(['integer', 'nullable']),
            ImportColumn::make('ground_handling_cost')
                ->numeric()
                ->rules(['numeric', 'nullable']),
            ImportColumn::make('fuel_100ll_cost')
                ->numeric()
                ->rules(['numeric', 'nullable']),
            ImportColumn::make('fuel_jeta_cost')
                ->numeric()
                ->rules(['numeric', 'nullable']),
            ImportColumn::make('fuel_mogas_cost')
                ->numeric()
                ->rules(['numeric', 'nullable']),
        ];
    }

    #[Override]
    public function getValidationRules(): array
    {
        // Filament skips the rules of an unmapped column; a row without a position is not an airport.
        return [...parent::getValidationRules(), 'lat' => ['required', 'numeric'], 'lon' => ['required', 'numeric']];
    }

    #[Override]
    public function resolveRecord(): Airport
    {
        // Upper-cased here because the id is matched and stored as given: the
        // `icao` mutator no longer writes the id for us, so a lower-case code
        // in the CSV would otherwise miss the existing row and import a second
        // airport under a differently cased id.
        return $this->findOrNew([
            'id' => strtoupper(trim((string) ($this->data['icao'] ?? ''))),
        ]);
    }
}
