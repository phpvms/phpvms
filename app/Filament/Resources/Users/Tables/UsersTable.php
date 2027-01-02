<?php

namespace App\Filament\Resources\Users\Tables;

use App\Enums\UserState;
use App\Filament\Resources\Users\Actions\EmailPilotsAction;
use App\Models\Airport;
use App\Models\User;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            // ident is built from the airline's code
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('airline'))
            ->columns([
                TextColumn::make('ident')
                    ->label('ID')
                    ->searchable(['pilot_id'])
                    ->sortable(['pilot_id']),

                TextColumn::make('callsign')
                    ->toggleable()
                    ->label(__('flights.callsign'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('name')
                    ->label(__('common.name'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('email')
                    ->toggleable()
                    ->label(__('common.email'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('created_at')
                    ->toggleable()
                    ->label(__('common.registered_on'))
                    ->dateTime('d/m/Y')
                    ->sortable(),

                TextColumn::make('home_airport.icao')
                    ->label(__('airports.home'))
                    ->default(fn (User $record): ?string => $record->home_airport_id)
                    ->toggleable()
                    ->sortable()
                    ->searchable(),

                TextColumn::make('roles.name')
                    ->label(trans_choice('common.role', 2))
                    ->badge()
                    ->toggleable(),

                TextColumn::make('state')
                    ->label(__('common.state'))
                    ->badge()
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                TrashedFilter::make(),

                SelectFilter::make('home_airport_id')
                    ->label(__('airports.home'))
                    ->relationship('home_airport', 'icao')
                    ->getOptionLabelFromRecordUsing(fn (Airport $record): string => $record->icao.' - '.$record->name)
                    ->searchable()
                    ->preload(),

                SelectFilter::make('curr_airport_id')
                    ->label(__('airports.current'))
                    ->relationship('current_airport', 'icao')
                    ->getOptionLabelFromRecordUsing(fn (Airport $record): string => $record->icao.' - '.$record->name)
                    ->searchable()
                    ->preload(),

                SelectFilter::make('roles')
                    ->label(trans_choice('common.role', 2))
                    ->relationship('roles', 'name')
                    ->multiple()
                    ->preload(),

                SelectFilter::make('state')
                    ->label(__('common.state'))
                    ->options(UserState::class),
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),
                    EmailPilotsAction::make(),
                    DeleteAction::make(),
                    ForceDeleteAction::make(),
                    RestoreAction::make(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    EmailPilotsAction::bulk(),
                    DeleteBulkAction::make()->authorizeIndividualRecords('delete'),
                    ForceDeleteBulkAction::make()->authorizeIndividualRecords('forceDelete'),
                    RestoreBulkAction::make()->authorizeIndividualRecords('restore'),
                ]),
            ])
            ->emptyStateActions([
            ]);
    }
}
