<?php

namespace App\Filament\Imports;

use App\Enums\FuelType;
use App\Models\Airline;
use App\Models\Airport;
use App\Models\Fare;
use App\Models\Rank;
use App\Models\Subfleet;
use App\Models\Typerating;
use App\Services\FareService;
use App\Services\FleetService;
use App\Support\Utils;
use Closure;
use Filament\Actions\Imports\Exceptions\RowImportFailedException;
use Filament\Actions\Imports\ImportColumn;
use Filament\Forms\Components\Field;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Override;

/**
 * @property Subfleet $record
 */
class SubfleetImporter extends Importer
{
    protected static ?string $model = Subfleet::class;

    protected static ?string $naturalKey = 'type';

    public static function getColumns(): array
    {
        return [
            ImportColumn::make('airline')
                ->relationship(resolveUsing: fn (?string $state): ?Airline => self::airline($state)),
            ImportColumn::make('hub')
                ->guess(['hub_id'])
                ->relationship(resolveUsing: fn (?string $state): ?Airport => self::airport($state)),
            ImportColumn::make('type')
                ->requiredMapping()
                ->rules(['required']),
            ImportColumn::make('simbrief_type'),
            ImportColumn::make('name')
                ->requiredMapping()
                ->rules(['required']),
            ImportColumn::make('cost_block_hour')
                ->numeric()
                ->rules(['nullable', 'numeric']),
            ImportColumn::make('cost_delay_minute')
                ->numeric()
                ->rules(['nullable', 'numeric']),
            ImportColumn::make('fuel_type')
                ->numeric()
                ->rules(['nullable', 'integer', Rule::enum(FuelType::class)]),
            ImportColumn::make('ground_handling_multiplier')
                ->numeric()
                ->rules(['nullable', 'integer']),
            ImportColumn::make('cargo_capacity')
                ->numeric()
                ->rules(['nullable', 'integer']),
            ImportColumn::make('fuel_capacity')
                ->numeric()
                ->rules(['nullable', 'integer']),
            ImportColumn::make('gross_weight')
                ->numeric()
                ->rules(['nullable', 'integer']),
            ImportColumn::make('fares')
                ->fillRecordUsing(function (): void {}),
            ImportColumn::make('ranks')
                ->fillRecordUsing(function (): void {}),
            ImportColumn::make('type_ratings')
                ->fillRecordUsing(function (): void {}),
        ];
    }

    #[Override]
    public static function deleteExisting(mixed $choice): ?Closure
    {
        DB::table('fleet_assignments')->whereNotNull('subfleet_id')->delete();

        foreach (['subfleet_rank', 'typerating_subfleet'] as $pivot) {
            DB::table($pivot)->delete();
        }

        return parent::deleteExisting($choice);
    }

    #[Override]
    protected static function deleteField(): Field
    {
        return parent::deleteField()->helperText(__('filament.import_delete_clears_subfleets'));
    }

    protected function beforeSave(): void
    {
        $fins = $this->record->finsTakenIn($this->record->airline_id);

        if ($fins->isNotEmpty()) {
            throw new RowImportFailedException(__('aircraft.fins_taken', ['fins' => $fins->implode(', ')]));
        }
    }

    protected function afterSave(): void
    {
        if (array_key_exists('fares', $this->data) && $this->data['fares'] != '') {
            $this->processFares($this->record, $this->data['fares']);
        }

        if (array_key_exists('ranks', $this->data) && $this->data['ranks'] != '') {
            $this->processRanks($this->record, $this->data['ranks']);
        }

        if (array_key_exists('type_ratings', $this->data) && $this->data['type_ratings'] != '') {
            $this->processTypeRatings($this->record, $this->data['type_ratings']);
        }
    }

    #[Override]
    public function resolveRecord(): Subfleet
    {
        return $this->findOrNew([
            'type' => $this->data['type'] ?? null,
        ]);
    }

    /**
     * Parse all of the fares in the multi-format
     */
    private function processFares(Subfleet $subfleet, string $col): void
    {
        $fares = Utils::parseMultiColumnValues($col);
        foreach ($fares as $fare_code => $fare_attributes) {
            if (\is_int($fare_code)) {
                $fare_code = $fare_attributes;
                $fare_attributes = [];
            }

            $fare = Fare::firstOrCreate(['code' => $fare_code], ['name' => $fare_code]);
            app(FareService::class)->setForSubfleet($subfleet, $fare, $fare_attributes);
            $fare->save();
        }
    }

    /**
     * Parse all of the rakns in the multi-format
     */
    private function processRanks(Subfleet $subfleet, string $col): void
    {
        $ranks = Utils::parseMultiColumnValues($col);
        foreach ($ranks as $rank_id => $rank_attributes) {
            if (!\is_array($rank_attributes)) {
                $rank_id = $rank_attributes;
                $rank_attributes = [];
            }

            $rank = Rank::firstOrCreate(['id' => $rank_id], ['name' => __('filament.import_rank_name', ['id' => $rank_id])]);
            app(FleetService::class)->addSubfleetToRank($subfleet, $rank, $rank_attributes);
            $rank->save();
        }
    }

    /**
     * Parse all of the type ratings in the multi-format
     */
    private function processTypeRatings(Subfleet $subfleet, string $col): void
    {
        $type_ratings = Utils::parseMultiColumnValues($col);
        foreach ($type_ratings as $typerating_id => $typerating_attributes) {
            if (!\is_array($typerating_attributes)) {
                $typerating_id = $typerating_attributes;
            }

            $typerating = Typerating::find($typerating_id);
            if ($typerating === null) {
                $typerating = new Typerating([
                    'name' => __('filament.import_type_rating_name', ['id' => $typerating_id]),
                    'type' => __('filament.import_type_rating_name', ['id' => $typerating_id]),
                ]);
                $typerating->id = (int) $typerating_id;
                $typerating->save();
            }

            app(FleetService::class)->addSubfleetToTypeRating($subfleet, $typerating);
        }
    }
}
