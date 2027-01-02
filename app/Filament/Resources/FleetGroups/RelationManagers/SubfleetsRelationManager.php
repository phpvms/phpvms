<?php

declare(strict_types=1);

namespace App\Filament\Resources\FleetGroups\RelationManagers;

use App\Filament\Actions\FleetGroupActions;
use App\Models\Subfleet;
use Filament\Actions\AttachAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DetachAction;
use Filament\Actions\DetachBulkAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Override;

class SubfleetsRelationManager extends RelationManager
{
    protected static string $relationship = 'subfleets';

    public function table(Table $table): Table
    {
        return $table
            ->inverseRelationship('fleetGroups')
            ->recordTitleAttribute('name')
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('airline'))
            ->columns([
                TextColumn::make('airline.name')
                    ->label(__('common.airline')),

                TextColumn::make('type')
                    ->label(__('common.type'))
                    ->searchable(),

                TextColumn::make('name')
                    ->label(__('common.name'))
                    ->searchable(),
            ])
            ->headerActions([
                AttachAction::make()
                    ->multiple()
                    ->preloadRecordSelect()
                    ->recordSelectSearchColumns(['type', 'name'])
                    // recordTitle() reads the airline off every option.
                    ->recordSelectOptionsQuery(fn (Builder $query): Builder => $query->with('airline'))
                    ->recordTitle(fn (Subfleet $record): string => implode(' - ', array_filter([$record->airline?->name, $record->type, $record->name]))),
            ])
            ->recordActions([
                DetachAction::make()
                    ->modalDescription(fn (Subfleet $record): ?string => $this->emptyWarning(new Collection([$record]))),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DetachBulkAction::make()
                        ->modalDescription(fn (Collection $records): ?string => $this->emptyWarning($records)),
                ]),
            ]);
    }

    /**
     * @param Collection<int, Subfleet> $records
     */
    private function emptyWarning(Collection $records): ?string
    {
        return FleetGroupActions::emptyWarning([$this->getOwnerRecord()->getKey()], FleetGroupActions::selection($records));
    }

    #[Override]
    protected static function getModelLabel(): string
    {
        return trans_choice('common.subfleet', 1);
    }

    #[Override]
    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return trans_choice('common.subfleet', 2);
    }
}
