<?php

namespace App\Filament\Imports;

use App\Models\Airline;
use App\Models\Airport;
use App\Services\AirportService;
use App\Support\Countries;
use Closure;
use Filament\Actions\Imports\Exceptions\RowImportFailedException;
use Filament\Actions\Imports\ImportColumn;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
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
                        $fail(__('filament.import_errors.unknown_country', ['value' => $value]));
                    }
                }]),
            ImportColumn::make('timezone'),
            ImportColumn::make('hub')
                ->fillRecordUsing(function (Airport $record, ?bool $state): void {
                    $record->hub = (bool) $state;
                })
                ->boolean()
                ->rules(['nullable', 'boolean']),
            ImportColumn::make('airlines')
                ->fillRecordUsing(function (): void {}),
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
    public static function deleteExisting(mixed $choice): ?Closure
    {
        DB::table('airline_hub')->delete();

        // An airport in use is soft-deleted, so what uses it keeps it. If the file has it, its row restores it.
        Airport::query()->inUse()->update(['deleted_at' => now()]);
        Airport::withTrashed()->whereNot(fn (Builder $query): Builder => $query->inUse())->toBase()->delete();

        return null;
    }

    /**
     * The column is the whole list, so an empty cell opens the hub to every
     * airline. A file without the column leaves the links alone.
     */
    protected function afterSave(): void
    {
        if (!array_key_exists('airlines', $this->data)) {
            return;
        }

        $codes = collect(explode(';', (string) $this->data['airlines']))
            ->map(fn (string $code): string => strtoupper(trim($code)))
            ->filter(fn (string $code): bool => $code !== '')
            ->unique();

        if ($codes->isNotEmpty() && !$this->record->hub) {
            throw new RowImportFailedException(__('filament.import_errors.airlines_need_hub'));
        }

        // Unlike Importer::airline(), a typo must not create an airline and reserve the hub for it.
        $airlines = Airline::query()->whereIn('icao', $codes)->pluck('id', 'icao');
        $unknown = $codes->first(fn (string $code): bool => !$airlines->has($code));

        if ($unknown !== null) {
            throw new RowImportFailedException(__('filament.import_errors.unknown_airline', ['icao' => $unknown]));
        }

        $this->record->syncAirlines($airlines->values());
    }

    #[Override]
    public function resolveRecord(): Airport
    {
        // Upper-cased here because the id is matched and stored as given: the
        // `icao` mutator no longer writes the id for us, so a lower-case code
        // in the CSV would otherwise miss the existing row and import a second
        // airport under a differently cased id.
        $icao = strtoupper(trim((string) ($this->data['icao'] ?? '')));

        // An airport from the catalog has an id that is not its ICAO.
        return app(AirportService::class)->findAirport($icao) ?? $this->findOrNew(['id' => $icao]);
    }
}
