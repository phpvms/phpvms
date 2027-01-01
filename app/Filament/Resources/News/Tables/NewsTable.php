<?php

namespace App\Filament\Resources\News\Tables;

use App\Enums\NewsStatus;
use App\Models\News;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class NewsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('subject')
                    ->label(__('filament.news_subject'))
                    ->searchable()
                    ->sortable()
                    ->limit(60),

                TextColumn::make('status')
                    ->label(__('filament.news_status'))
                    ->state(fn (News $record): NewsStatus => $record->status())
                    ->badge(),

                TextColumn::make('published_at')
                    ->label(__('filament.news_published_at'))
                    ->dateTime()
                    ->sortable(),

                TextColumn::make('user.name')
                    ->label(trans_choice('common.user', 1))
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label(__('common.created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('updated_at')
                    ->label(__('common.updated_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('filament.news_status'))
                    ->options(NewsStatus::class)
                    ->query(function (Builder $query, array $data): void {
                        /** @var Builder<News> $query */
                        $status = NewsStatus::tryFrom((string) ($data['value'] ?? ''));

                        if ($status instanceof NewsStatus) {
                            $query->withStatus($status);
                        }
                    }),
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),

                    DeleteAction::make(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
