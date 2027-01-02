<?php

namespace App\Filament\Resources\Subfleets\Tables;

use App\Filament\Actions\FleetDeleteWarning;
use App\Filament\Actions\FleetGroupActions;
use App\Models\Airport;
use App\Models\File;
use App\Models\Subfleet;
use App\Services\FileService;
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
use Illuminate\Database\Eloquent\Collection;

class SubfleetsTable
{
    public static function configure(Table $table): Table
    {

        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('common.name'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('airline.name')
                    ->label(__('common.airline'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('type')
                    ->label(__('common.type'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('home.icao')
                    ->label(__('airports.home'))
                    ->default(fn (Subfleet $record): ?string => $record->hub_id)
                    ->searchable()
                    ->sortable(),

                TextColumn::make('all_aircraft_count')
                    ->label(__('common.aircraft'))
                    ->counts('allAircraft')
                    ->sortable(),
            ])
            ->filters([
                TrashedFilter::make(),

                SelectFilter::make('airline')
                    ->relationship('airline', 'name')
                    ->label(__('common.airline'))
                    ->searchable()
                    ->preload(),

                SelectFilter::make('hub_id')
                    ->label(__('airports.home'))
                    ->relationship('home', 'icao')
                    ->getOptionLabelFromRecordUsing(fn (Airport $record): string => $record->icao.' - '.$record->name)
                    ->searchable()
                    ->preload(),
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),
                    DeleteAction::make()->schema(FleetDeleteWarning::forRecord(...)),
                    ForceDeleteAction::make()->schema(FleetDeleteWarning::forRecord(...))->before(function (Subfleet $record): void {
                        $record->files()->each(function (File $file): void {
                            app(FileService::class)->removeFile($file);
                        });
                    }),
                    RestoreAction::make(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    FleetGroupActions::add(),
                    FleetGroupActions::remove(),
                    DeleteBulkAction::make()->schema(FleetDeleteWarning::forRecords(...)),
                    ForceDeleteBulkAction::make()->schema(FleetDeleteWarning::forRecords(...))->before(function (Collection $records): void {
                        /** @var Collection<int, Subfleet> $records */
                        $records->each(fn (Subfleet $record) => $record->files()->each(function (File $file): void {
                            app(FileService::class)->removeFile($file);
                        }));
                    }),
                    RestoreBulkAction::make(),
                ]),
            ])
            ->emptyStateActions([
            ]);
    }
}
