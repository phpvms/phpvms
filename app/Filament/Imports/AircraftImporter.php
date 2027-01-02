<?php

namespace App\Filament\Imports;

use App\Enums\AircraftState;
use App\Enums\AircraftStatus;
use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\Subfleet;
use App\Support\ICAO;
use App\Support\Units\Fuel;
use App\Support\Units\Mass;
use Closure;
use Filament\Actions\Imports\Exceptions\RowImportFailedException;
use Filament\Actions\Imports\ImportColumn;
use Filament\Forms\Components\Field;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Override;

/**
 * @property Aircraft $record
 */
class AircraftImporter extends Importer
{
    protected static ?string $model = Aircraft::class;

    protected static ?string $naturalKey = 'registration';

    public static function getColumns(): array
    {
        return [
            ImportColumn::make('subfleet')
                ->requiredMapping()
                ->relationship(resolveUsing: fn (?string $state): ?Subfleet => self::subfleet($state))
                ->rules(['required']),
            ImportColumn::make('icao')
                ->rules(['max:4']),
            ImportColumn::make('iata')
                ->rules(['max:4']),
            ImportColumn::make('airport')
                ->guess(['airport_id'])
                ->relationship(resolveUsing: fn (?string $state): ?Airport => self::airport($state)),
            ImportColumn::make('hub')
                ->guess(['hub_id'])
                ->relationship(resolveUsing: fn (?string $state): ?Airport => self::airport($state)),
            ImportColumn::make('landing_time')
                ->rules(['nullable', 'datetime']),
            ImportColumn::make('name')
                ->requiredMapping()
                ->rules(['required']),
            ImportColumn::make('registration')
                ->requiredMapping()
                ->rules(['required']),
            ImportColumn::make('fin'),
            ImportColumn::make('hex_code'),
            ImportColumn::make('selcal'),
            ImportColumn::make('dow')
                ->fillRecordUsing(function (Aircraft $record, ?float $state): void {
                    $record->dow = $state > 0 ? Mass::make($state, setting('units.weight')) : null;
                })
                ->numeric()
                ->rules(['nullable', 'numeric']),
            ImportColumn::make('mtow')
                ->fillRecordUsing(function (Aircraft $record, ?float $state): void {
                    $record->mtow = $state > 0 ? Mass::make($state, setting('units.weight')) : null;
                })
                ->numeric()
                ->rules(['nullable', 'numeric']),
            ImportColumn::make('mlw')
                ->fillRecordUsing(function (Aircraft $record, ?float $state): void {
                    $record->mlw = $state > 0 ? Mass::make($state, setting('units.weight')) : null;
                })
                ->numeric()
                ->rules(['nullable', 'numeric']),
            ImportColumn::make('zfw')
                ->fillRecordUsing(function (Aircraft $record, ?float $state): void {
                    $record->zfw = $state > 0 ? Mass::make($state, setting('units.weight')) : null;
                })
                ->numeric()
                ->rules(['nullable', 'numeric']),
            ImportColumn::make('simbrief_type')
                ->rules(['nullable', 'max:25']),
            ImportColumn::make('fuel_onboard')
                ->fillRecordUsing(function (Aircraft $record, ?float $state): void {
                    $record->fuel_onboard = $state === null ? null : Fuel::make($state, setting('units.fuel'));
                })
                ->numeric()
                ->rules(['nullable', 'numeric']),
            ImportColumn::make('flight_time')
                ->numeric()
                ->rules(['nullable', 'integer']),
            ImportColumn::make('status')
                ->requiredMapping()
                ->rules(['required', Rule::enum(AircraftStatus::class)]),
            ImportColumn::make('state')
                ->numeric()
                ->rules(['required', 'integer', Rule::enum(AircraftState::class)]),
        ];
    }

    #[Override]
    public static function deleteExisting(mixed $choice): ?Closure
    {
        DB::table('fleet_assignments')->whereNotNull('aircraft_id')->delete();

        return parent::deleteExisting($choice);
    }

    #[Override]
    protected static function deleteField(): Field
    {
        return parent::deleteField()->helperText(__('filament.import_delete_clears_aircraft'));
    }

    #[Override]
    public function resolveRecord(): Aircraft
    {
        return $this->findOrNew([
            'registration' => $this->data['registration'] ?? null,
        ]);
    }

    #[Override]
    protected static function unitNote(): ?string
    {
        return __('filament.import_units_aircraft', ['weight' => setting('units.weight'), 'fuel' => setting('units.fuel')]);
    }

    protected function beforeSave(): void
    {
        $this->refuseTakenFin();

        if (!$this->record->hex_code) {
            $this->record->hex_code = ICAO::createHexCode($this->record->subfleet?->airline?->country);
        }

        if (!array_key_exists('state', $this->data) || $this->data['state'] === null) {
            $this->record->state = AircraftState::PARKED;
        }
    }

    /** Not a column rule: a file without a FIN column can still move the aircraft to another airline. */
    private function refuseTakenFin(): void
    {
        $taken = filled($this->record->fin) && Aircraft::query()
            ->inFleetOf($this->record->subfleet?->airline_id)
            ->where('fin', $this->record->fin)
            ->whereKeyNot($this->record->id)
            ->exists();

        if ($taken) {
            throw new RowImportFailedException(__('validation.unique', ['attribute' => 'FIN']));
        }
    }
}
