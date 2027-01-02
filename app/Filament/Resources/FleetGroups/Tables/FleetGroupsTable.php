<?php

declare(strict_types=1);

namespace App\Filament\Resources\FleetGroups\Tables;

use App\Models\FleetGroup;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class FleetGroupsTable
{
    public static function configure(Table $table): Table
    {
        // Deleted flights and bundles count, because they also keep the group
        // from being deleted.
        $withDeleted = fn (Builder $query): Builder => $query->withoutGlobalScope(SoftDeletingScope::class);

        return $table
            // Not on the columns: the delete actions need these counts too.
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->withCount([
                'subfleets',
                'aircraft',
                'flights' => $withDeleted,
                'bundles' => $withDeleted,
            ]))
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')
                    ->label(__('common.name'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('subfleets_count')
                    ->label(trans_choice('common.subfleet', 2))
                    ->sortable(),

                TextColumn::make('aircraft_count')
                    ->label(__('common.aircraft'))
                    ->sortable(),

                TextColumn::make('flights_count')
                    ->label(trans_choice('common.flight', 2))
                    ->sortable(),

                TextColumn::make('bundles_count')
                    ->label(__('filament.bundles.nav_label'))
                    ->sortable(),
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),
                    DeleteAction::make()
                        ->hidden(self::isInUse(...)),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->authorizeIndividualRecords(fn (FleetGroup $record): Response => self::isInUse($record)
                            ? Response::deny(__('filament.fleet_groups.in_use_skipped'))
                            : Response::allow()),
                ]),
            ]);
    }

    /** FleetGroup::isInUse() without a query per row. */
    private static function isInUse(FleetGroup $record): bool
    {
        return $record->flights_count + $record->bundles_count > 0;
    }
}
