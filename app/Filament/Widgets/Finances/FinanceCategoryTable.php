<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Finances;

use App\Enums\FinanceCategory;
use App\Filament\Concerns\ReadsPageFilters;
use App\Filament\Pages\Finances;
use App\Models\JournalTransaction;
use App\Queries\FinanceReportQuery;
use Filafly\Icons\Phosphor\Enums\Phosphor;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * Profit and loss per finance category and currency. Clicking a row narrows
 * the transactions ledger (a separate Livewire component) through the
 * `finance-filter` event; the "Lines" action drills into transaction groups.
 */
class FinanceCategoryTable extends TableWidget
{
    use ReadsPageFilters;

    protected static ?string $pollingInterval = null;

    protected int|string|array $columnSpan = 'full';

    /**
     * Per-currency totals for the share-of-costs column, built once a request.
     *
     * @var array<string, array{credits: int, debits: int, net: int, count: int}>|null
     */
    private ?array $currencyTotals = null;

    #[Override]
    public static function canView(): bool
    {
        return Finances::canAccess();
    }

    /**
     * A category repeats once per currency, so the key carries both.
     *
     * @param JournalTransaction $record
     */
    #[Override]
    public function getTableRecordKey(Model|array $record): string
    {
        return $record->category.'|'.$record->currency;
    }

    /**
     * Filament resolves a clicked row with `find($key)`, which cannot work for
     * grouped rows without a primary key. The grouped result is a handful of
     * rows, so the key is matched against it directly.
     */
    #[Override]
    protected function resolveTableRecord(?string $key): Model|array|null
    {
        if ($key === null) {
            return null;
        }

        return $this->report()->categoriesQuery()->get()
            ->first(fn (JournalTransaction $row): bool => $this->getTableRecordKey($row) === $key);
    }

    #[Override]
    public function table(Table $table): Table
    {
        return $table
            ->query($this->report()->categoriesQuery())
            ->heading(__('filament.finances.category_heading'))
            ->defaultKeySort(false)
            ->paginated(false)
            ->recordAction('filter')
            ->columns([
                TextColumn::make('category')
                    ->label(__('common.category'))
                    ->formatStateUsing(fn (string $state): string => FinanceCategory::fromRow($state)->getLabel())
                    ->icon(fn (string $state): string => FinanceCategory::fromRow($state)->getIcon()),

                TextColumn::make('currency')
                    ->label(__('filament.finances.currency'))
                    ->visible(fn (): bool => $this->report()->hasMultipleCurrencies()),

                TextColumn::make('sum_credits')
                    ->label(__('common.credit'))
                    ->alignEnd()
                    ->formatStateUsing(fn (int|string|null $state, JournalTransaction $record): string => money((int) $state, $record->currency)->format()),

                TextColumn::make('sum_debits')
                    ->label(__('common.debit'))
                    ->alignEnd()
                    ->formatStateUsing(fn (int|string|null $state, JournalTransaction $record): string => money((int) $state, $record->currency)->format()),

                TextColumn::make('net')
                    ->label(__('common.net'))
                    ->alignEnd()
                    ->state(fn (JournalTransaction $record): int => (int) $record->sum_credits - (int) $record->sum_debits)
                    ->formatStateUsing(fn (int $state, JournalTransaction $record): string => money($state, $record->currency)->format())
                    ->color(fn (int $state): string => $state >= 0 ? 'success' : 'danger'),

                TextColumn::make('share')
                    ->label(__('filament.finances.share_of_costs'))
                    ->alignEnd()
                    ->state(fn (JournalTransaction $record): string => $this->shareOfCosts($record)),
            ])
            ->recordActions([
                // The row click target. Hidden visually; the click does the work.
                Action::make('filter')
                    ->extraAttributes(['class' => 'hidden'])
                    ->action(fn (JournalTransaction $record) => $this->dispatch('finance-filter', category: $record->category, group: null)),

                Action::make('lines')
                    ->label(__('filament.finances.lines'))
                    ->icon(Phosphor::ListBulletsLight)
                    ->modalHeading(fn (JournalTransaction $record): string => __('filament.finances.lines_heading', [
                        'category' => FinanceCategory::fromRow($record->category)->getLabel(),
                    ]))
                    ->modalContent(function (JournalTransaction $record): Factory|View {
                        $category = FinanceCategory::fromRow($record->category);

                        return view('filament.widgets.finances.category-lines', [
                            'category' => $category,
                            'currency' => $record->currency,
                            'lines'    => $this->report()->groupsQuery($category)
                                ->where('journal_transactions.currency', $record->currency)
                                ->get(),
                        ]);
                    })
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel(__('common.close')),
            ]);
    }

    /**
     * Narrow the ledger to one group of a category and close the lines modal.
     */
    public function filterToGroup(string $category, ?string $group): void
    {
        $this->dispatch('finance-filter', category: $category, group: $group);
        $this->unmountAction();
    }

    private function report(): FinanceReportQuery
    {
        return new FinanceReportQuery(
            $this->filterStartDate(),
            $this->filterEndDate(),
            $this->filterAirlines(),
        );
    }

    /**
     * @return array<string, array{credits: int, debits: int, net: int, count: int}>
     */
    private function totals(): array
    {
        return $this->currencyTotals ??= $this->report()->totals();
    }

    /**
     * The row's debits as a percentage of every debit in the same currency;
     * a dash when that currency has none.
     */
    private function shareOfCosts(JournalTransaction $record): string
    {
        $total = $this->totals()[$record->currency]['debits'] ?? 0;

        if ($total === 0) {
            return '—';
        }

        return number_format((int) $record->sum_debits / $total * 100, 1).'%';
    }
}
