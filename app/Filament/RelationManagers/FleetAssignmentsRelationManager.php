<?php

declare(strict_types=1);

namespace App\Filament\RelationManagers;

use App\Features\Fleet\Actions\AssignFleet;
use App\Features\Fleet\Data\FleetSelection;
use App\Features\Fleet\Enums\FleetAssignMode;
use App\Features\Fleet\Enums\FleetOwner;
use App\Features\Fleet\Queries\ListsLeftEmpty;
use App\Filament\Forms\Components\FleetPicker;
use App\Models\Aircraft;
use App\Models\FleetAssignment;
use App\Models\FleetGroup;
use App\Models\Flight;
use App\Models\FlightBundle;
use App\Models\Subfleet;
use Filafly\Icons\Phosphor\Enums\Phosphor;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Gate;
use Override;

/**
 * What a flight or bundle lists itself: groups, subfleets and aircraft in one
 * table. Each row shows what the admin picked, so a group stays one row.
 */
class FleetAssignmentsRelationManager extends RelationManager
{
    use AuthorizesThroughOwner;

    /** Tells the page that its fleet figures are out of date. */
    public const string UPDATED = 'fleet-list.updated';

    protected static string $relationship = 'fleetAssignments';

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing($this->listed(...))
            ->recordTitle($this->name(...))
            ->columns([
                TextColumn::make('kind')
                    ->label(__('common.type'))
                    ->badge()
                    ->color('gray')
                    ->state(fn (FleetAssignment $record): string => match (true) {
                        $record->group_id !== null    => __('filament.fleet_groups.label'),
                        $record->subfleet_id !== null => trans_choice('common.subfleet', 1),
                        default                       => __('common.aircraft'),
                    }),

                TextColumn::make('name')
                    ->label(__('common.name'))
                    ->state($this->name(...)),

                TextColumn::make('aircraft_count')
                    ->label(__('common.aircraft'))
                    ->state($this->aircraftCount(...)),
            ])
            ->emptyStateIcon(Phosphor::AirplaneTiltLight)
            ->emptyStateHeading(__('filament.fleet_list.empty'))
            ->emptyStateDescription($this->inheritance(...))
            ->description(fn (): ?string => $this->hasOnlyEmptyGroups() ? $this->inheritance() : null)
            ->headerActions([
                Action::make('assign_fleet')
                    ->authorize(fn (): bool => Gate::allows('update', $this->getOwnerRecord()))
                    ->label(__('filament.fleet_list.add'))
                    ->icon(Phosphor::PlusCircleLight)
                    ->schema(FleetPicker::fields(required: true))
                    ->successNotificationTitle(__('filament.fleet_list.added'))
                    ->action(function (array $data, Action $action): void {
                        app(AssignFleet::class)->handle(
                            $this->owner(),
                            [$this->getOwnerRecord()->getKey()],
                            FleetPicker::selection($data),
                            FleetAssignMode::Add,
                        );

                        $action->success();
                        $this->dispatch(self::UPDATED);
                    }),
            ])
            ->recordActions([
                DeleteAction::make()
                    ->label(__('filament.fleet_list.remove'))
                    ->modalHeading(fn (FleetAssignment $record): string => __('filament.fleet_list.remove_heading', ['name' => $this->name($record)]))
                    ->modalDescription(fn (FleetAssignment $record): ?string => $this->emptyWarning(new Collection([$record])))
                    ->modalSubmitActionLabel(__('filament.fleet_list.remove'))
                    ->successNotificationTitle(__('filament.fleet_list.removed'))
                    ->after(fn () => $this->dispatch(self::UPDATED)),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->label(__('filament.fleet_list.remove_selected'))
                        ->modalHeading(__('filament.fleet_list.remove_selected'))
                        ->modalDescription(fn (Collection $records): ?string => $this->emptyWarning($records))
                        ->modalSubmitActionLabel(__('filament.fleet_list.remove'))
                        ->successNotificationTitle(__('filament.fleet_list.removed'))
                        ->after(fn () => $this->dispatch(self::UPDATED)),
                ]),
            ]);
    }

    /**
     * @param  Builder<FleetAssignment> $query
     * @return Builder<FleetAssignment>
     */
    private function listed(Builder $query): Builder
    {
        return $query
            // Deleted subfleets and aircraft are not accepted. A group is
            // always listed, because it can be filled again.
            ->where(fn (Builder $entries): Builder => $entries->live()->orWhereNotNull('group_id'))
            ->with([
                'subfleet' => fn (Relation $subfleet) => $subfleet->with('airline')->withCount('allAircraft'),
                'aircraft.subfleet',
                'group.subfleets' => fn (Relation $subfleets) => $subfleets->withCount('allAircraft'),
                'group.aircraft'  => fn (Relation $aircraft) => $aircraft->has('subfleet'),
            ]);
    }

    /**
     * What applies while nothing on the list can be flown.
     */
    private function inheritance(): string
    {
        return __($this->owner() === FleetOwner::Flight
            ? 'filament.fleet_list.empty_flight'
            : 'filament.fleet_list.empty_bundle');
    }

    private function hasOnlyEmptyGroups(): bool
    {
        $entries = FleetAssignment::query()->where($this->owner()->value, $this->getOwnerRecord()->getKey());

        return $entries->clone()->whereNotNull('group_id')->exists() && $entries->live()->doesntExist();
    }

    private function name(FleetAssignment $record): string
    {
        return match (true) {
            $record->group instanceof FleetGroup  => $record->group->name,
            $record->subfleet instanceof Subfleet => FleetPicker::subfleetLabel($record->subfleet),
            $record->aircraft instanceof Aircraft => FleetPicker::aircraftLabel($record->aircraft),
            default                               => '',
        };
    }

    private function aircraftCount(FleetAssignment $record): int
    {
        if ($record->group instanceof FleetGroup) {
            $subfleets = $record->group->subfleets;

            return (int) $subfleets->sum('all_aircraft_count')
                + $record->group->aircraft->whereNotIn('subfleet_id', $subfleets->modelKeys())->count();
        }

        return $record->subfleet instanceof Subfleet ? (int) $record->subfleet->all_aircraft_count : 1;
    }

    /**
     * @param Collection<int, FleetAssignment> $records
     */
    private function emptyWarning(Collection $records): ?string
    {
        $emptied = app(ListsLeftEmpty::class)->without($this->owner(), [$this->getOwnerRecord()->getKey()], new FleetSelection(
            subfleetIds: $records->pluck('subfleet_id')->filter()->all(),
            aircraftIds: $records->pluck('aircraft_id')->filter()->all(),
            groupIds: $records->pluck('group_id')->filter()->all(),
        ));

        return match (true) {
            $emptied === 0                        => null,
            $this->owner() === FleetOwner::Flight => trans_choice('filament.fleet_list.opens_flights', 1),
            default                               => __('filament.fleet_list.opens_bundle'),
        };
    }

    private function owner(): FleetOwner
    {
        /** @var Flight|FlightBundle $record */
        $record = $this->getOwnerRecord();

        return $record instanceof Flight ? FleetOwner::Flight : FleetOwner::Bundle;
    }

    #[Override]
    protected static function getModelLabel(): string
    {
        return __('filament.fleet_list.entry');
    }

    #[Override]
    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('filament.fleet_list.title');
    }
}
