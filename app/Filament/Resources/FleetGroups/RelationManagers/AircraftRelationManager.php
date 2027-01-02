<?php

declare(strict_types=1);

namespace App\Filament\Resources\FleetGroups\RelationManagers;

use App\Filament\Actions\FleetGroupActions;
use App\Models\Aircraft;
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

class AircraftRelationManager extends RelationManager
{
    protected static string $relationship = 'aircraft';

    public function table(Table $table): Table
    {
        return $table
            ->inverseRelationship('fleetGroups')
            ->recordTitleAttribute('registration')
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('subfleet'))
            ->columns([
                TextColumn::make('registration')
                    ->label(__('aircraft.registration'))
                    ->searchable(),

                TextColumn::make('name')
                    ->label(__('common.name'))
                    ->searchable(),

                TextColumn::make('subfleet.type')
                    ->label(trans_choice('common.subfleet', 1))
                    ->placeholder(__('filament.fleet_groups.deleted')),
            ])
            ->headerActions([
                AttachAction::make()
                    ->multiple()
                    ->preloadRecordSelect()
                    ->recordSelectSearchColumns(['registration', 'name'])
                    // An aircraft of a deleted subfleet is never accepted.
                    ->recordSelectOptionsQuery(fn (Builder $query): Builder => $query->has('subfleet')->with('subfleet'))
                    ->recordTitle(fn (Aircraft $record): string => implode(' - ', array_filter([$record->registration, $record->subfleet?->type, $record->name]))),
            ])
            ->recordActions([
                DetachAction::make()
                    ->modalDescription(fn (Aircraft $record): ?string => $this->emptyWarning(new Collection([$record]))),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DetachBulkAction::make()
                        ->modalDescription(fn (Collection $records): ?string => $this->emptyWarning($records)),
                ]),
            ]);
    }

    /**
     * @param Collection<int, Aircraft> $records
     */
    private function emptyWarning(Collection $records): ?string
    {
        return FleetGroupActions::emptyWarning([$this->getOwnerRecord()->getKey()], FleetGroupActions::selection($records));
    }

    #[Override]
    protected static function getModelLabel(): string
    {
        return __('common.aircraft');
    }

    #[Override]
    protected static function getPluralModelLabel(): string
    {
        return __('common.aircraft');
    }

    #[Override]
    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('common.aircraft');
    }
}
