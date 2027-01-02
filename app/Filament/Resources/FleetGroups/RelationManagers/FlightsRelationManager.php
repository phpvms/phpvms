<?php

declare(strict_types=1);

namespace App\Filament\Resources\FleetGroups\RelationManagers;

use App\Filament\Resources\FlightBundles\Resources\Flight\FlightResource;
use App\Models\Flight;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Override;

/** Read-only: a flight's own page decides which groups it accepts. */
class FlightsRelationManager extends RelationManager
{
    protected static string $relationship = 'flights';

    public function table(Table $table): Table
    {
        return $table
            // Deleted flights still keep the group from being deleted.
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->withoutGlobalScope(SoftDeletingScope::class)
                ->with(['airline', 'dpt_airport', 'arr_airport']))
            ->columns([
                TextColumn::make('ident')
                    ->label(trans_choice('common.flight', 1).' #')
                    ->searchable(['flight_number']),

                TextColumn::make('dpt_airport.icao')
                    ->label(__('flights.dep'))
                    ->default(fn (Flight $record): ?string => $record->dpt_airport_id),

                TextColumn::make('arr_airport.icao')
                    ->label(__('flights.arr'))
                    ->default(fn (Flight $record): ?string => $record->arr_airport_id),

                TextColumn::make('deleted_at')
                    ->label(__('common.status'))
                    ->badge()
                    ->color('danger')
                    ->formatStateUsing(fn (): string => __('filament.fleet_groups.deleted')),
            ])
            // Null for a flight this admin may not edit.
            ->recordUrl(fn (Flight $record): ?string => FlightResource::getGlobalSearchResultUrl($record));
    }

    #[Override]
    protected static function getModelLabel(): string
    {
        return trans_choice('common.flight', 1);
    }

    #[Override]
    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return trans_choice('common.flight', 2);
    }
}
