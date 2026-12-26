<?php

declare(strict_types=1);

namespace App\Services\Awards;

use App\Enums\FlightType;
use App\Enums\PirepPhase;
use App\Enums\PirepSource;
use App\Enums\PirepState;
use App\Enums\SimType;
use Filament\QueryBuilder\Constraints\Constraint;
use Filament\QueryBuilder\Constraints\NumberConstraint;
use Filament\QueryBuilder\Constraints\SelectConstraint;
use Filament\QueryBuilder\Constraints\TextConstraint;

/**
 * The `pireps` query-builder vocabulary, generated from the live schema so a
 * newly added column shows up with no code change (design D2).
 *
 * This is the inner vocabulary of the PIREP constraint (design D4), which
 * nests a `RuleBuilder` over it to describe *one* PIREP. It stands alone all
 * the same (design D10): a PIREP report table hands the same array to
 * `QueryBuilder::make()->constraints(...)`.
 *
 * Resolution order per column is: override map wins, then the denylist, then
 * the column type decides the constraint class.
 *
 * Every constraint names a bare `pireps` column, never a dotted one -- see
 * design D3 and the note on `UserConstraints`.
 */
class PirepConstraints
{
    /**
     * Columns that are never useful award criteria: the primary key, opaque
     * record pointers, free-text blobs, and bookkeeping timestamps.
     *
     * Numeric foreign keys are excluded by the `*_id` rule in `make()`
     * rather than listed here. The airport columns are varchar ICAO codes,
     * not numeric keys, so they survive it -- deliberately, since "arrived
     * at KJFK" is one of the most useful criteria there is.
     */
    private const array DENIED = [
        'id',
        'flight_id',
        'route',
        'notes',
        'updated_at',
        'deleted_at',
    ];

    /**
     * @return array<int, Constraint>
     */
    public static function make(): array
    {
        return SchemaConstraints::build('pireps', self::DENIED, self::overrides());
    }

    /**
     * Columns whose generated constraint would be wrong or unreadable: enums
     * that need select options, and abbreviated or unit-bearing names.
     *
     * @return array<string, Constraint>
     */
    private static function overrides(): array
    {
        return [
            'state' => SelectConstraint::make('state')
                ->label(__('awards.columns.pireps.state'))
                ->options(PirepState::class)
                ->multiple(),
            'status' => SelectConstraint::make('status')
                ->label(__('awards.columns.pireps.status'))
                ->options(PirepPhase::class)
                ->multiple(),
            'source' => SelectConstraint::make('source')
                ->label(__('awards.columns.pireps.source'))
                ->options(PirepSource::class)
                ->multiple()
                ->nullable(),
            'sim_type' => SelectConstraint::make('sim_type')
                ->label(__('awards.columns.pireps.sim_type'))
                ->options(SimType::class)
                ->multiple()
                ->nullable(),
            'flight_type' => SelectConstraint::make('flight_type')
                ->label(__('awards.columns.pireps.flight_type'))
                ->options(FlightType::class)
                ->multiple(),
            'dpt_airport_id' => SchemaConstraints::airport('dpt_airport_id', __('awards.columns.pireps.dpt_airport_id')),
            'arr_airport_id' => SchemaConstraints::airport('arr_airport_id', __('awards.columns.pireps.arr_airport_id')),
            'alt_airport_id' => SchemaConstraints::airport('alt_airport_id', __('awards.columns.pireps.alt_airport_id'))
                ->nullable(),
            'level' => NumberConstraint::make('level')
                ->label(__('awards.columns.pireps.level'))
                ->integer()
                ->nullable(),
            'flight_time' => NumberConstraint::make('flight_time')
                ->label(__('awards.columns.pireps.flight_time'))
                ->integer()
                ->nullable(),
            'planned_flight_time' => NumberConstraint::make('planned_flight_time')
                ->label(__('awards.columns.pireps.planned_flight_time'))
                ->integer()
                ->nullable(),
            'zfw' => NumberConstraint::make('zfw')
                ->label(__('awards.columns.pireps.zfw', ['unit' => config('phpvms.internal_units.mass')]))
                ->nullable(),
            'landing_rate' => NumberConstraint::make('landing_rate')
                ->label(__('awards.columns.pireps.landing_rate'))
                ->nullable(),
            'source_name' => TextConstraint::make('source_name')
                ->label(__('awards.columns.pireps.source_name'))
                ->nullable(),
        ];
    }
}
