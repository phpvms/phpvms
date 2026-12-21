<?php

namespace App\Filament\Resources\Users\RelationManagers;

use App\Filament\Concerns\DispatchesUserAwardEvents;
use App\Models\Award;
use Filament\Actions\BulkActionGroup;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Override;

class AwardsRelationManager extends RelationManager
{
    use DispatchesUserAwardEvents;

    protected static string $relationship = 'awards';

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
                    ->label(__('common.name')),

                TextColumn::make('description')
                    ->label(__('common.description')),

                ImageColumn::make('image')
                    ->label(__('common.image'))
                    ->url(fn (Award $record) => $record->image_url),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                $this->userAwardAttachAction(),
            ])
            ->recordActions([
                $this->userAwardDetachAction(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    $this->userAwardDetachBulkAction(),
                ]),
            ])
            ->emptyStateActions([
            ]);
    }

    #[Override]
    protected static function getModelLabel(): string
    {
        return __('common.award');
    }

    #[Override]
    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return str(__('common.award'))
            ->plural()
            ->toString();
    }
}
