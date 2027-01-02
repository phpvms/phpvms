<?php

namespace App\Filament\Imports;

use App\Enums\ExpenseType;
use App\Enums\ExpenseUnit;
use App\Enums\FlightType;
use App\Models\Aircraft;
use App\Models\Airline;
use App\Models\Airport;
use App\Models\Expense;
use App\Models\Subfleet;
use Filament\Actions\Imports\Exceptions\RowImportFailedException;
use Filament\Actions\Imports\ImportColumn;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Override;

class ExpenseImporter extends Importer
{
    protected static ?string $model = Expense::class;

    protected static ?string $naturalKey = 'name';

    public static function getColumns(): array
    {
        return [
            ImportColumn::make('airline')
                ->relationship(resolveUsing: fn (?string $state): ?Airline => self::airline($state)),
            ImportColumn::make('name')
                ->requiredMapping()
                ->rules(['required']),
            ImportColumn::make('amount')
                ->requiredMapping()
                ->numeric()
                ->rules(['required', 'numeric', 'min:0', 'max:9999999999.99']),
            ImportColumn::make('type')
                ->requiredMapping()
                ->rules(['required', Rule::enum(ExpenseType::class)]),
            ImportColumn::make('charged_per')
                ->rules(['nullable', Rule::enum(ExpenseUnit::class)])
                ->fillRecordUsing(fn (Expense $record, ?string $state): ExpenseUnit => $record->charged_per = ExpenseUnit::tryFrom((string) $state) ?? ExpenseUnit::FLIGHT),
            ImportColumn::make('flight_type')
                ->fillRecordUsing(function (Expense $record, ?string $state): void {
                    $types = array_values(array_filter(array_map(trim(...), explode(',', (string) $state)), filled(...)));

                    foreach ($types as $type) {
                        if (FlightType::tryFrom($type) === null) {
                            throw new RowImportFailedException(__('filament.import_errors.unknown_flight_type', ['value' => $type]));
                        }
                    }

                    $record->setAttribute('flight_type', $types === [] ? null : $types);
                }),
            ImportColumn::make('charge_to_user')
                ->boolean()
                // Older exports wrote false as a blank cell.
                ->rules(['nullable', 'boolean'])
                ->fillRecordUsing(fn (Expense $record, ?bool $state): int => $record->charge_to_user = (int) $state),
            ImportColumn::make('multiplier')
                ->boolean()
                ->rules(['nullable', 'boolean'])
                ->fillRecordUsing(fn (Expense $record, ?bool $state): int => $record->multiplier = (int) $state),
            ImportColumn::make('active')
                ->boolean()
                ->rules(['nullable', 'boolean'])
                ->fillRecordUsing(fn (Expense $record, ?bool $state): int => $record->active = (int) ($state ?? true)),
            ImportColumn::make('ref_model_type')
                ->guess(['ref_model']),
            ImportColumn::make('ref_model_id'),
        ];
    }

    protected function beforeFill(): void
    {
        $type = (string) ($this->data['ref_model_type'] ?? '');

        // A general expense: blank, or the class name older exports wrote.
        if ($type === '' || class_basename($type) === 'Expense') {
            $this->data['ref_model_type'] = Expense::class;
            $this->data['ref_model_id'] = null;

            return;
        }

        if (!str_contains((string) $this->data['ref_model_type'], 'App\Models\\')) {
            $this->data['ref_model_type'] = 'App\Models\\'.$this->data['ref_model_type'];
        }

        $class = $this->data['ref_model_type'];
        $id = $this->data['ref_model_id'];

        if ($class === Aircraft::class) {
            Log::info('Trying to import expense on aircraft, registration: '.$id);

            if (is_numeric($id)) {
                $obj = Aircraft::where('id', $id)->first();
            } else {
                $obj = Aircraft::where('registration', $id)->first();
            }
        } elseif ($class === Airport::class) {
            Log::info('Trying to import expense on airport, icao: '.$id);
            $obj = Airport::where('icao', $id)->first();
        } elseif ($class === Subfleet::class) {
            Log::info('Trying to import expense on subfleet, type: '.$id);
            if (is_numeric($id)) {
                $obj = Subfleet::where('id', $id)->first();
            } else {
                $obj = Subfleet::where('type', $id)->first();
            }
        } else {
            throw new RowImportFailedException(__('filament.import_errors.unknown_ref_model_type', ['value' => $this->data['ref_model_type']]));
        }

        if (!$obj) {
            throw new RowImportFailedException(__('filament.import_errors.ref_model_missing', ['type' => $this->data['ref_model_type'], 'id' => $id]));
        }

        $this->data['ref_model_id'] = $obj->id;
    }

    /**
     * Checked on the record, because a file without the unit can still change the type
     */
    protected function beforeSave(): void
    {
        /** @var Expense $expense */
        $expense = $this->record;

        if ($expense->type !== ExpenseType::FLIGHT && ($expense->charged_per ?? ExpenseUnit::FLIGHT) !== ExpenseUnit::FLIGHT) {
            throw new RowImportFailedException(__('filament.import_errors.rate_needs_flight'));
        }
    }

    #[Override]
    public function resolveRecord(): Expense
    {
        return $this->findOrNew([
            'name' => $this->data['name'] ?? null,
        ]);
    }
}
