<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Finances;

use App\Filament\Concerns\BuildsFinanceReport;
use App\Filament\Concerns\HasFinanceMoneyColumns;
use App\Filament\Concerns\ReadsPageFilters;
use App\Filament\Pages\Finances;
use App\Models\Airport;
use App\Models\JournalTransaction;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * The most and least profitable routes or aircraft of the period, from the
 * PIREP-linked airline transactions. The default sort is net descending, so
 * the first page is the top ten; sorting net ascending shows the losers.
 */
class FinanceProfitabilityTable extends TableWidget
{
    use BuildsFinanceReport;
    use HasFinanceMoneyColumns;
    use ReadsPageFilters;

    protected static ?string $pollingInterval = null;

    protected int|string|array $columnSpan = 'full';

    /**
     * What the rows are grouped by: `route` or `aircraft`.
     */
    public string $dimension = 'route';

    #[Override]
    public static function canView(): bool
    {
        return Finances::canAccess();
    }

    /**
     * The table is built in the `booted` hook, before this action runs, so it
     * has to be rebuilt for the new dimension to show up.
     */
    public function setDimension(string $dimension): void
    {
        $this->dimension = $dimension === 'aircraft' ? 'aircraft' : 'route';
        $this->resetTable();
    }

    /**
     * Grouped rows have no primary key, so the key is the dimension, the
     * group and the currency (a route repeats once per currency).
     */
    #[Override]
    public function getTableRecordKey(Model|array $record): string
    {
        $group = $this->dimension === 'route'
            ? data_get($record, 'dpt_airport_id').'|'.data_get($record, 'arr_airport_id')
            : (string) data_get($record, 'id');

        return $this->dimension.'|'.$group.'|'.data_get($record, 'currency');
    }

    #[Override]
    public function table(Table $table): Table
    {
        return $table
            ->query($this->report()->profitabilityQuery($this->dimension))
            ->heading(__('filament.finances.profitability_heading'))
            ->defaultKeySort(false)
            ->paginated([10, 25, 50])
            ->defaultPaginationPageOption(10)
            ->headerActions([
                $this->dimensionAction('route', __('filament.finances.by_route')),
                $this->dimensionAction('aircraft', __('filament.finances.by_aircraft')),
            ])
            ->columns([
                TextColumn::make('label')
                    ->label($this->dimension === 'route' ? __('filament.finances.route') : __('common.aircraft'))
                    ->state(fn (JournalTransaction $record): string => $this->dimension === 'route'
                        ? $this->airportCode($record->getAttribute('dpt_airport_id')).' → '.$this->airportCode($record->getAttribute('arr_airport_id'))
                        : (string) $record->getAttribute('registration'))
                    ->fontFamily('mono'),

                TextColumn::make('currency')
                    ->label(__('filament.finances.currency'))
                    ->visible(fn (): bool => $this->hasMultipleCurrencies()),

                TextColumn::make('flights')
                    ->label(__('filament.finances.flights'))
                    ->alignEnd()
                    ->sortable(query: fn (Builder $query, string $direction): Builder => $this->report()->orderProfitabilityBy($query, $this->dimension, 'flights', $direction)),

                $this->moneyColumn('sum_credits')
                    ->label(__('common.revenue'))
                    ->formatStateUsing(fn (int|string|null $state, JournalTransaction $record): string => money((int) $state, $record->currency)->format()),

                $this->moneyColumn('sum_debits')
                    ->label(__('common.expenses'))
                    ->formatStateUsing(fn (int|string|null $state, JournalTransaction $record): string => money((int) $state, $record->currency)->format()),

                $this->moneyColumn('net')
                    ->label(__('common.net'))
                    ->sortable(query: fn (Builder $query, string $direction): Builder => $this->report()->orderProfitabilityBy($query, $this->dimension, 'net', $direction))
                    ->formatStateUsing(fn (int|string|null $state, JournalTransaction $record): string => money((int) $state, $record->currency)->format())
                    ->color(fn (int|string|null $state): string => (int) $state >= 0 ? 'success' : 'danger'),

                $this->moneyColumn('net_per_flight')
                    ->label(__('filament.finances.net_per_flight'))
                    ->state(fn (JournalTransaction $record): string => (int) $record->getAttribute('flights') === 0
                        ? '—'
                        : money(intdiv((int) $record->getAttribute('net'), (int) $record->getAttribute('flights')), $record->currency)->format()),
            ]);
    }

    /**
     * A header toggle; the active dimension takes the primary colour.
     */
    private function dimensionAction(string $dimension, string $label): Action
    {
        return Action::make($dimension)
            ->label($label)
            ->color($this->dimension === $dimension ? 'primary' : 'gray')
            ->action(fn () => $this->setDimension($dimension));
    }

    private function airportCode(?string $id): ?string
    {
        // One query for the page of routes.
        $icaos = once(fn () => Airport::withTrashed()
            ->whereKey($this->getTableRecords()->flatMap(fn (JournalTransaction $record): array => [
                $record->getAttribute('dpt_airport_id'),
                $record->getAttribute('arr_airport_id'),
            ]))
            ->pluck('icao', 'id'));

        return $icaos[$id] ?? $id;
    }
}
