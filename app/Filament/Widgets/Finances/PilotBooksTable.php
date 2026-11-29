<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Finances;

use App\Filament\Concerns\ReadsPageFilters;
use App\Filament\Pages\Finances;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use App\Queries\PilotFinanceQuery;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Override;

/**
 * Every pilot with a journal: the whole-account balance next to what was paid
 * and charged in the period. The airline picker narrows the money, not the
 * pilots.
 */
class PilotBooksTable extends TableWidget
{
    use ReadsPageFilters;

    protected static ?string $pollingInterval = null;

    protected int|string|array $columnSpan = 'full';

    #[Override]
    public static function canView(): bool
    {
        return Finances::canAccess();
    }

    #[Override]
    public function table(Table $table): Table
    {
        $report = new PilotFinanceQuery($this->filterStartDate(), $this->filterEndDate(), $this->filterAirlines());

        return $table
            ->query($report->query())
            ->heading(__('filament.finances.pilots_heading'))
            ->defaultKeySort(false)
            ->paginated([25, 50, 100])
            ->defaultPaginationPageOption(25)
            ->columns([
                TextColumn::make('name')
                    ->label(__('filament.finances.pilot'))
                    ->description(fn (User $record): string => $record->ident)
                    ->url(fn (User $record): string => UserResource::getUrl('edit', ['record' => $record]))
                    ->searchable(['users.name', 'users.pilot_id'])
                    ->sortable(query: fn (Builder $query, string $direction): Builder => $query->reorder()->orderBy('users.name', $direction)),

                TextColumn::make('airline.icao')
                    ->label(__('filament.finances.home_airline')),

                TextColumn::make('balance')
                    ->label(__('filament.finances.pilot_balance_whole_account'))
                    ->alignEnd()
                    ->extraAttributes(['class' => 'tabular-nums'])
                    ->sortable(query: fn (Builder $query, string $direction): Builder => $query->reorder()->orderBy('journals.balance', $direction))
                    ->formatStateUsing(fn (int|string|null $state, User $record): string => money((int) $state, (string) $record->getAttribute('currency'))->format()),

                TextColumn::make('period_credits')
                    ->label(__('filament.finances.paid_in_period'))
                    ->alignEnd()
                    ->extraAttributes(['class' => 'tabular-nums'])
                    ->sortable(query: fn (Builder $query, string $direction): Builder => $query->reorder()->orderBy('period_credits', $direction))
                    ->formatStateUsing(fn (int|string|null $state, User $record): string => money((int) $state, (string) $record->getAttribute('currency'))->format()),

                TextColumn::make('period_debits')
                    ->label(__('filament.finances.charged_in_period'))
                    ->alignEnd()
                    ->extraAttributes(['class' => 'tabular-nums'])
                    ->sortable(query: fn (Builder $query, string $direction): Builder => $query->reorder()->orderBy('period_debits', $direction))
                    ->formatStateUsing(fn (int|string|null $state, User $record): string => money((int) $state, (string) $record->getAttribute('currency'))->format()),

                TextColumn::make('period_net')
                    ->label(__('common.net'))
                    ->alignEnd()
                    ->extraAttributes(['class' => 'tabular-nums'])
                    ->state(fn (User $record): int => (int) $record->getAttribute('period_credits') - (int) $record->getAttribute('period_debits'))
                    ->sortable(query: fn (Builder $query, string $direction): Builder => $report->orderByNet($query, $direction))
                    ->formatStateUsing(fn (int|string|null $state, User $record): string => money((int) $state, (string) $record->getAttribute('currency'))->format())
                    ->color(fn (int|string|null $state): string => (int) $state >= 0 ? 'success' : 'danger'),
            ]);
    }
}
