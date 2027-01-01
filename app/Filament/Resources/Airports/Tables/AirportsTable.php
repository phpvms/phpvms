<?php

namespace App\Filament\Resources\Airports\Tables;

use App\Filament\Resources\Airports\Actions\AirportDeleteActions;
use App\Filament\Resources\Airports\AirportResource;
use App\Models\Airport;
use App\Support\Countries;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AirportsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns(components: [
                TextColumn::make('icao')
                    ->label('ICAO')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('iata')
                    ->label('IATA')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('name')
                    ->label(__('common.name'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('location')
                    ->label(__('user.location'))
                    ->searchable()
                    ->sortable(),

                IconColumn::make('hub')
                    ->label(__('airports.hub'))
                    ->boolean()
                    ->sortable(),

                TextInputColumn::make(name: 'ground_handling_cost')
                    ->rules(['nullable', 'numeric', 'min:0', 'max:999999.99'])
                    ->label(__('airports.ground_handling_cost'))
                    ->toggleable(isToggledHiddenByDefault: true),

                TextInputColumn::make('fuel_jeta_cost')
                    ->rules(['nullable', 'numeric', 'min:0', 'max:999999.99'])
                    ->label(__('airports.fuel_jeta_cost'))
                    ->toggleable(isToggledHiddenByDefault: true),

                TextInputColumn::make('fuel_100ll_cost')
                    ->rules(['nullable', 'numeric', 'min:0', 'max:999999.99'])
                    ->label(__('airports.fuel_100ll_cost'))
                    ->toggleable(isToggledHiddenByDefault: true),

                TextInputColumn::make('fuel_mogas_cost')
                    ->rules(['nullable', 'numeric', 'min:0', 'max:999999.99'])
                    ->label(__('airports.fuel_mogas_cost'))
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->recordUrl(fn (Airport $record): string => AirportResource::getUrl('edit', ['record' => $record]))
            ->filters([
                Filter::make('only_hubs')
                    ->label(__('airports.only_hubs'))
                    ->query(fn (Builder $query): Builder => $query->where('hub', 1)),

                SelectFilter::make('country')
                    ->label(label: __('common.country'))
                    ->options(Countries::getSelectList())
                    ->searchable()
                    ->native(false),

                TrashedFilter::make(),
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make()
                        ->url(fn (Airport $record): string => AirportResource::getUrl('edit', ['record' => $record])),
                    AirportDeleteActions::delete(),
                    AirportDeleteActions::forceDelete(),
                    RestoreAction::make(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    AirportDeleteActions::bulkDelete(),
                    AirportDeleteActions::bulkForceDelete(),
                    RestoreBulkAction::make(),
                ]),
            ])
            ->emptyStateActions([
            ]);
    }
}
