<?php

namespace App\Filament\Resources\Pireps\RelationManagers;

use App\Models\Pirep;
use App\Services\Finance\PirepFinanceService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Override;

class TransactionsRelationManager extends RelationManager
{
    protected static string $relationship = 'transactions';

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
            ->recordTitleAttribute('memo')
            ->paginated(false)
            ->columns([
                TextColumn::make('memo')
                    ->label(__('common.memo')),

                TextColumn::make('credit')
                    ->label(__('common.credit'))
                    ->color('success')
                    ->extraAttributes(['class' => 'fi-pirep-money-mono'])
                    ->money(setting('units.currency'), 100),

                TextColumn::make('debit')
                    ->label(__('common.debit'))
                    ->color('danger')
                    ->extraAttributes(['class' => 'fi-pirep-money-mono'])
                    ->money(setting('units.currency'), 100),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                Action::make('recalculate_finances')
                    ->authorize(fn (): bool => Gate::allows('update', $this->getOwnerRecord()))
                    ->label(__('filament.recalculate_finances'))
                    ->action(function (): void {
                        assert($this->getOwnerRecord() instanceof Pirep);

                        app(PirepFinanceService::class)->processFinancesForPirep($this->getOwnerRecord());

                        Notification::make()
                            ->success()
                            ->title(__('filament.finances_recalculated'))
                            ->send();
                    }),
            ])
            ->recordActions([
                //
            ])
            ->toolbarActions([
                //
            ]);
    }

    #[Override]
    protected static function getModelLabel(): string
    {
        return trans_choice( 'pireps.transaction', 1);
    }

    #[Override]
    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return trans_choice('pireps.transaction', 2);
    }
}
