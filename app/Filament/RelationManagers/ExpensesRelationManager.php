<?php

namespace App\Filament\RelationManagers;

use App\Enums\ExpenseType;
use App\Enums\ExpenseUnit;
use App\Filament\Resources\Expenses\Schemas\ExpenseForm;
use App\Models\Aircraft;
use App\Models\Expense;
use App\Models\Subfleet;
use Filafly\Icons\Phosphor\Enums\Phosphor;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Override;

class ExpensesRelationManager extends RelationManager
{
    protected static string $relationship = 'expenses';

    #[Override]
    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->rule('max:255')
                    ->label(__('common.name'))
                    ->string()
                    ->required(),

                TextInput::make('amount')
                    ->numeric()
                    ->step(0.01)
                    ->minValue(0)
                    ->maxValue(9999999999.99)
                    ->label(__('common.amount'))
                    ->required(),

                ExpenseForm::chargedPerSelect(),

                Select::make('type')
                    ->label(__('common.type'))
                    ->options(ExpenseType::class)
                    ->live()
                    ->required(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')
                    ->label(__('common.name')),

                TextColumn::make('amount')
                    ->label(__('common.amount'))
                    ->money(setting('units.currency')),

                TextColumn::make('charged_per')
                    ->label(__('expenses.charged_per'))
                    ->state(fn (Expense $record): ?ExpenseUnit => $record->type === ExpenseType::FLIGHT ? $record->charged_per : null)
                    ->badge(),

                TextColumn::make('type')
                    ->label(__('common.type'))
                    ->badge(),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                CreateAction::make()
                    ->icon(Phosphor::PlusCircleLight)
                    ->mutateDataUsing(function (array $data, RelationManager $livewire): array {
                        $ownerRecord = $livewire->getOwnerRecord();
                        if ($ownerRecord instanceof Subfleet) {
                            $data['airline_id'] = $ownerRecord->airline_id;
                        } elseif ($ownerRecord instanceof Aircraft) {
                            $data['airline_id'] = $ownerRecord->subfleet->airline_id;
                        }

                        return $data;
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
            ])
            ->emptyStateActions([
                CreateAction::make()
                    ->icon(Phosphor::PlusCircleLight)
                    ->mutateDataUsing(function (array $data, RelationManager $livewire): array {
                        $ownerRecord = $livewire->getOwnerRecord();
                        if ($ownerRecord instanceof Subfleet) {
                            $data['airline_id'] = $ownerRecord->airline_id;
                        } elseif ($ownerRecord instanceof Aircraft) {
                            $data['airline_id'] = $ownerRecord->subfleet->airline_id;
                        }

                        return $data;
                    }),
            ]);
    }

    #[Override]
    protected static function getModelLabel(): string
    {
        return __('expenses.expense');
    }

    #[Override]
    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return str(__('expenses.expense'))
            ->plural()
            ->toString();
    }
}
