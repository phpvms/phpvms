<?php

namespace App\Filament\Resources\Awards\RelationManagers;

use App\Filament\Concerns\DispatchesUserAwardEvents;
use Filament\Actions\BulkActionGroup;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model as EloquentModel;
use Override;

class UsersRelationManager extends RelationManager
{
    use DispatchesUserAwardEvents;

    protected static string $relationship = 'users';

    #[Override]
    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                //
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')
                    ->label(__('common.name'))
                    ->sortable()
                    ->searchable(),

                TextColumn::make('pivot.created_at')
                    ->label(__('filament.awarded'))
                    ->since()
                    ->dateTooltip('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                $this->userAwardAttachAction()
                    ->preloadRecordSelect(),
            ])
            ->recordActions([
                $this->userAwardDetachAction(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    $this->userAwardDetachBulkAction(),
                ]),
            ]);
    }

    #[Override]
    protected static function getModelLabel(): string
    {
        return trans_choice('common.user', 1);
    }

    #[Override]
    public static function getTitle(EloquentModel $ownerRecord, string $pageClass): string
    {
        return trans_choice('common.user', 2);
    }
}
