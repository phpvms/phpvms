<?php

namespace App\Filament\Resources\FlightBundles\Resources\Flight\Tables;

use App\Filament\Resources\FlightBundles\Resources\Flight\Schemas\FlightForm;
use App\Jobs\RecomputeBundleVisibility;
use App\Models\Airport;
use App\Models\Flight;
use App\Models\FlightBundle;
use App\Models\Subfleet;
use Filafly\Icons\Phosphor\Enums\Phosphor;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class FlightsTable
{
    public static function configure(Table $table): Table
    {

        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['airline', 'bundle', 'dpt_airport', 'arr_airport']))
            ->columns([
                TextColumn::make('ident')
                    ->label(trans_choice('common.flight', 1).' #')
                    ->searchable(['flight_number'])
                    ->sortable(['airline_id', 'flight_number']),

                // An airport's id is not always its ICAO; a catalog lookup stores the catalog's id.
                TextColumn::make('dpt_airport.icao')
                    ->label(__('flights.dep'))
                    ->default(fn (Flight $record): ?string => $record->dpt_airport_id)
                    ->alignCenter()
                    ->searchable()
                    ->sortable(),

                TextColumn::make('arr_airport.icao')
                    ->label(__('flights.arr'))
                    ->default(fn (Flight $record): ?string => $record->arr_airport_id)
                    ->alignCenter()
                    ->searchable()
                    ->sortable(),

                TextColumn::make('departure_time')
                    ->label(__('flights.departuretime'))
                    ->time('H:i')
                    ->alignCenter()
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('arrival_time')
                    ->label(__('flights.arrivaltime'))
                    ->time('H:i')
                    ->alignCenter()
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('notes')
                    ->label(__('common.notes'))
                    ->toggleable(isToggledHiddenByDefault: true),

                // Self-saving. `visible` is a cron-managed derivative of `enabled`,
                // so the toggle queues the same recompute the enable/disable bulk
                // actions do rather than leaving the status badge stale.
                ToggleColumn::make('enabled')
                    ->label(__('common.enabled'))
                    ->rules(fn (Flight $record): array => [FlightForm::enableRule($record)])
                    ->alignCenter()
                    ->sortable()
                    ->afterStateUpdated(function (Flight $record): void {
                        RecomputeBundleVisibility::dispatch((int) $record->bundle_id);
                    }),

                TextColumn::make('status_badge')
                    ->label(__('common.status'))
                    ->badge()
                    ->state(fn (Flight $record): string => self::flightStatusBadge($record)[0])
                    ->color(fn (Flight $record): string => self::flightStatusBadge($record)[1]),
            ])
            ->filters([
                TrashedFilter::make(),

                SelectFilter::make('airline')
                    ->relationship('airline', 'name')
                    ->label(__('common.airline'))
                    ->searchable()
                    ->preload(),

                SelectFilter::make('dpt_airport')
                    ->label(__('airports.departure'))
                    ->relationship('dpt_airport', 'icao')
                    ->getOptionLabelFromRecordUsing(fn (Airport $record): string => $record->icao.' - '.$record->name)
                    ->searchable()
                    ->preload(),

                SelectFilter::make('arr_airport')
                    ->label(__('airports.arrival'))
                    ->relationship('arr_airport', 'icao')
                    ->getOptionLabelFromRecordUsing(fn (Airport $record): string => $record->icao.' - '.$record->name)
                    ->searchable()
                    ->preload(),
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),
                    // Deleting a leg out from under a live tour strands it, so
                    // the confirmation says who it affects. A null falls back to
                    // Filament's own confirmation text.
                    DeleteAction::make()
                        ->modalDescription(fn (Flight $record): ?string => FlightForm::deleteWarning([$record->id])
                            ?? FlightForm::liveTourWarning($record->bundle)),
                    ForceDeleteAction::make()
                        ->modalDescription(fn (Flight $record): ?string => FlightForm::deleteWarning([$record->id])),
                    RestoreAction::make(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('enable')
                        ->authorize('update', Flight::class)
                        ->label(__('common.enable'))
                        ->icon(Phosphor::CheckCircleLight)
                        ->color('success')
                        ->requiresConfirmation()
                        ->action(function (Collection $records): void {
                            self::bulkSetEnabled($records, true);
                        })
                        ->deselectRecordsAfterCompletion(),

                    BulkAction::make('disable')
                        ->authorize('update', Flight::class)
                        ->label(__('common.disable'))
                        ->icon(Phosphor::MinusCircleLight)
                        ->color('warning')
                        ->requiresConfirmation()
                        ->action(function (Collection $records): void {
                            self::bulkSetEnabled($records, false);
                        })
                        ->deselectRecordsAfterCompletion(),

                    BulkAction::make('move_to_bundle')
                        ->authorize('update', Flight::class)
                        ->label(__('filament.flights.bulk_actions.move_to_bundle'))
                        ->icon(Phosphor::ArrowsLeftRightLight)
                        ->schema([
                            Select::make('bundle_id')
                                ->label(__('filament.flights.fields.bundle'))
                                ->options(fn (): array => FlightBundle::query()
                                    ->orderBy('name')
                                    ->pluck('name', 'id')
                                    ->all())
                                ->searchable()
                                ->required()
                                ->exists('flight_bundles', 'id'),
                        ])
                        ->action(function (Collection $records, array $data): void {
                            self::bulkMoveToBundle($records, (int) $data['bundle_id']);
                        })
                        ->deselectRecordsAfterCompletion(),

                    BulkAction::make('attach_subfleets')
                        ->authorize('update', Flight::class)
                        ->label(__('filament.flights.bulk_actions.attach_subfleets'))
                        ->icon(Phosphor::LinkLight)
                        ->schema([
                            Select::make('subfleet_ids')
                                ->label(__('filament.flights.bulk_actions.subfleets_field'))
                                ->multiple()
                                ->options(fn (): array => self::subfleetSelectOptions())
                                ->searchable()
                                ->required(),
                        ])
                        ->action(function (Collection $records, array $data): void {
                            self::bulkSyncSubfleets($records, $data['subfleet_ids'], attach: true);
                        })
                        ->deselectRecordsAfterCompletion(),

                    BulkAction::make('detach_subfleets')
                        ->authorize('update', Flight::class)
                        ->label(__('filament.flights.bulk_actions.detach_subfleets'))
                        ->icon(Phosphor::LinkBreakLight)
                        ->color('danger')
                        ->requiresConfirmation()
                        ->schema([
                            Select::make('subfleet_ids')
                                ->label(__('filament.flights.bulk_actions.subfleets_field'))
                                ->multiple()
                                ->options(fn (): array => self::subfleetSelectOptions())
                                ->searchable()
                                ->required(),
                        ])
                        ->action(function (Collection $records, array $data): void {
                            self::bulkSyncSubfleets($records, $data['subfleet_ids'], attach: false);
                        })
                        ->deselectRecordsAfterCompletion(),

                    DeleteBulkAction::make()
                        ->modalDescription(fn (Collection $records): ?string => FlightForm::deleteWarning($records->modelKeys())),
                    ForceDeleteBulkAction::make()
                        ->modalDescription(fn (Collection $records): ?string => FlightForm::deleteWarning($records->modelKeys())),
                    RestoreBulkAction::make(),
                ]),
            ])
            ->emptyStateActions([
            ]);
    }

    /**
     * Four-state status badge derived from flight + bundle state. Mirrors
     * `FlightForm::flightStatusBadge()` so the column and the edit-page badge
     * stay in lockstep. The `bundle` relation is eager-loaded via
     * `modifyQueryUsing()` so this incurs no extra query per row.
     *
     * @return array{0: string, 1: string} [label, color]
     */
    protected static function flightStatusBadge(Flight $record): array
    {
        if (!$record->enabled) {
            return [__('filament.flights.status.disabled'), 'danger'];
        }

        $bundle = $record->bundle;
        $bundleBlocking = $bundle instanceof FlightBundle
            && ($bundle->deleted_at !== null || !$bundle->enabled);

        if ($bundleBlocking) {
            return [__('filament.flights.status.disabled_by_bundle'), 'danger'];
        }

        if ($record->visible) {
            return [__('filament.flights.status.enabled_in_window'), 'success'];
        }

        return [__('filament.flights.status.enabled_out_of_window'), 'warning'];
    }

    /**
     * Bulk update `flights.enabled` and dispatch a visibility recompute per
     * affected bundle so the cron-managed `visible` column refreshes without
     * waiting for the nightly run.
     *
     * @param Collection<int, Flight> $records
     */
    protected static function bulkSetEnabled(Collection $records, bool $enabled): void
    {
        $ids = $records->pluck('id')->all();

        if ($ids === []) {
            return;
        }

        Flight::query()->whereIn('id', $ids)->update(['enabled' => $enabled]);

        $records->pluck('bundle_id')
            ->filter()
            ->unique()
            ->each(fn (int|string $bundleId): mixed => RecomputeBundleVisibility::dispatch((int) $bundleId));

        Notification::make()
            ->title(__($enabled
                ? 'filament.flights.notifications.enabled'
                : 'filament.flights.notifications.disabled', ['count' => count($ids)]))
            ->success()
            ->send();
    }

    /**
     * Reassign every selected flight to the chosen bundle and recompute
     * visibility for both the originating bundles and the destination bundle.
     *
     * @param Collection<int, Flight> $records
     */
    protected static function bulkMoveToBundle(Collection $records, int $bundleId): void
    {
        $ids = $records->pluck('id')->all();

        if ($ids === []) {
            return;
        }

        $bundle = FlightBundle::query()->find($bundleId);

        if (!$bundle instanceof FlightBundle) {
            return;
        }

        $oldBundleIds = $records->pluck('bundle_id')->filter()->unique()->all();

        Flight::query()->whereIn('id', $ids)->update(['bundle_id' => $bundleId]);

        collect($oldBundleIds)
            ->push($bundleId)
            ->unique()
            ->each(fn (int|string $id): mixed => RecomputeBundleVisibility::dispatch((int) $id));

        Notification::make()
            ->title(__('filament.flights.notifications.moved', [
                'count'  => count($ids),
                'bundle' => $bundle->name,
            ]))
            ->success()
            ->send();
    }

    /**
     * Attach or detach the given subfleet ids on every selected flight via the
     * `flight_subfleet` pivot. Attach uses `syncWithoutDetaching` to stay
     * idempotent; detach is a straight `detach`.
     *
     * @param Collection<int, Flight> $records
     * @param array<int, int|string>  $subfleetIds
     */
    protected static function bulkSyncSubfleets(Collection $records, array $subfleetIds, bool $attach): void
    {
        if ($subfleetIds === []) {
            return;
        }

        $ids = collect($subfleetIds)->map(fn (int|string $id): int => (int) $id)->all();

        $records->each(function (Flight $flight) use ($ids, $attach): void {
            if ($attach) {
                $flight->subfleets()->syncWithoutDetaching($ids);
            } else {
                $flight->subfleets()->detach($ids);
            }
        });

        Notification::make()
            ->title(__($attach
                ? 'filament.flights.notifications.attached'
                : 'filament.flights.notifications.detached', [
                    'count'     => $records->count(),
                    'subfleets' => count($ids),
                ]))
            ->success()
            ->send();
    }

    /**
     * Build the {id => "Airline - Name"} option list used by the attach/detach
     * subfleet bulk actions. Eager-loads `airline` to avoid N+1.
     *
     * @return array<int, string>
     */
    protected static function subfleetSelectOptions(): array
    {
        return Subfleet::query()
            ->with('airline:id,name')
            ->orderBy('name')
            ->get()
            ->mapWithKeys(fn (Subfleet $subfleet): array => [
                $subfleet->id => trim(($subfleet->airline?->name ? $subfleet->airline->name.' - ' : '').$subfleet->name),
            ])
            ->all();
    }
}
