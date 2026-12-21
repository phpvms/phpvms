<?php

namespace App\Filament\Resources\Users\RelationManagers;

use App\Events\AwardRemoved;
use App\Models\Award;
use App\Models\UserAward;
use Filament\Actions\AttachAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DetachAction;
use Filament\Actions\DetachBulkAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Override;

class AwardsRelationManager extends RelationManager
{
    protected static string $relationship = 'awards';

    /** @var list<UserAward> rows a detach is about to delete, announced once it has */
    private array $detaching = [];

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
                AttachAction::make(),
            ])
            ->recordActions([
                DetachAction::make()
                    ->before(function (Award $record): void {
                        $this->detaching = UserAward::query()
                            ->where('user_id', $this->getOwnerRecord()->getKey())
                            ->where('award_id', $record->getKey())
                            ->get()
                            ->all();
                    })
                    ->after(function (): void {
                        foreach ($this->detaching as $userAward) {
                            AwardRemoved::dispatch($userAward);
                        }
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DetachBulkAction::make(),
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
