<?php

namespace App\Filament\Resources\Expenses\Tables;

use App\Enums\ExpenseType;
use App\Enums\ExpenseUnit;
use App\Models\Expense;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ExpensesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('common.name'))
                    ->sortable()
                    ->searchable(),

                TextColumn::make('type')
                    ->label(__('common.type'))
                    ->sortable()
                    ->badge(),

                TextColumn::make('amount')
                    ->label(__('common.amount'))
                    ->sortable()
                    ->money(setting('units.currency')),

                TextColumn::make('charged_per')
                    ->label(__('expenses.charged_per'))
                    ->state(fn (Expense $record): ?ExpenseUnit => $record->type === ExpenseType::FLIGHT ? $record->charged_per : null)
                    ->badge(),

                TextColumn::make('airline.name')
                    ->label(__('common.airline'))
                    ->sortable()
                    ->searchable(),

                IconColumn::make('active')
                    ->label(__('common.active'))
                    ->boolean()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label(__('common.type'))
                    ->options(ExpenseType::class)
                    ->multiple(),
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
            ])
            ->emptyStateActions([
            ]);
    }
}
