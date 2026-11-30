<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Finances;

use App\Enums\FinanceCategory;
use App\Filament\Actions\Drawer;
use App\Filament\Concerns\BuildsFinanceReport;
use App\Filament\Concerns\HasFinanceMoneyColumns;
use App\Filament\Concerns\ReadsPageFilters;
use App\Filament\Pages\Finances;
use App\Models\JournalTransaction;
use Filafly\Icons\Phosphor\Enums\Phosphor;
use Filament\Actions\Action;
use Filament\Schemas\Components\View;
use Filament\Support\Enums\Width;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * Profit and loss per finance category and currency. Clicking a row opens
 * the category in the branded drawer (totals and transaction groups), from
 * which the transactions ledger (a separate Livewire component) is narrowed
 * through the `finance-filter` event.
 */
class FinanceCategoryTable extends TableWidget
{
    use BuildsFinanceReport;
    use HasFinanceMoneyColumns;
    use ReadsPageFilters;

    /**
     * The row action that opens a category in the branded drawer.
     */
    public const string DETAILS = 'details';

    protected static ?string $pollingInterval = null;

    protected int|string|array $columnSpan = 'full';

    #[Override]
    public static function canView(): bool
    {
        return Finances::canAccess();
    }

    /**
     * A category repeats once per currency, so the key carries both. The
     * currency is a `char(5)` column that postgres reads back blank-padded,
     * and the key loses that padding on its round trip through the browser,
     * so it is trimmed here to match in {@see resolveTableRecord()}.
     */
    #[Override]
    public function getTableRecordKey(Model|array $record): string
    {
        return data_get($record, 'category').'|'.rtrim((string) data_get($record, 'currency'));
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
            ->recordAction(self::DETAILS)
            ->columns([
                TextColumn::make('category')
                    ->label(__('common.category'))
                    ->formatStateUsing(fn (string $state): string => FinanceCategory::fromRow($state)->getLabel())
                    ->icon(fn (string $state): string => FinanceCategory::fromRow($state)->getIcon()),

                TextColumn::make('currency')
                    ->label(__('filament.finances.currency'))
                    ->visible(fn (): bool => $this->hasMultipleCurrencies()),

                $this->moneyColumn('sum_credits')
                    ->label(__('common.credit'))
                    ->formatStateUsing(fn (int|string|null $state, JournalTransaction $record): string => money((int) $state, $record->currency)->format()),

                $this->moneyColumn('sum_debits')
                    ->label(__('common.debit'))
                    ->formatStateUsing(fn (int|string|null $state, JournalTransaction $record): string => money((int) $state, $record->currency)->format()),

                $this->moneyColumn('net')
                    ->label(__('common.net'))
                    ->state(fn (JournalTransaction $record): int => (int) $record->getAttribute('sum_credits') - (int) $record->getAttribute('sum_debits'))
                    ->formatStateUsing(fn (int $state, JournalTransaction $record): string => money($state, $record->currency)->format())
                    ->color(fn (int $state): string => $state >= 0 ? 'success' : 'danger'),

                TextColumn::make('share')
                    ->label(__('filament.finances.share_of_costs'))
                    ->alignEnd()
                    ->state(fn (JournalTransaction $record): string => $this->shareOfCosts($record)),
            ])
            // One onward arrow, not a one-item menu: the row click opens the
            // same drawer, the arrow keeps it discoverable and keyboard reachable.
            ->recordActions([
                $this->detailsAction()->iconButton()->color('gray'),
            ]);
    }

    /**
     * The row click target: a read-only branded drawer with the category's
     * totals and lines in the row's currency. Its submit narrows the ledger
     * to the whole category.
     */
    private function detailsAction(): Action
    {
        return Drawer::configure(
            Action::make(self::DETAILS)
                ->label(__('filament-actions::view.single.label'))
                ->icon(Phosphor::CaretRightLight)
                ->modalHeading(fn (JournalTransaction $record): string => FinanceCategory::fromRow((string) $record->getAttribute('category'))->getLabel())
                ->modalDescription(fn (JournalTransaction $record): string => __('filament.finances.category_drawer_description', [
                    'start'    => $this->filterStartDate()->format('j M Y'),
                    'end'      => $this->filterEndDate()->format('j M Y'),
                    'currency' => $record->currency,
                ]))
                ->modalSubmitActionLabel(__('filament.finances.show_in_transactions'))
                ->modalCancelActionLabel(__('common.close'))
                ->action(fn (JournalTransaction $record) => $this->dispatch('finance-filter', category: (string) $record->getAttribute('category'), group: null)),
            [
                View::make('filament.widgets.finances.category-drawer')
                    ->viewData(fn (JournalTransaction $record): array => $this->drawerData($record)),
            ],
            // Wide enough for the five-column lines table without scrolling.
            Width::TwoExtraLarge,
        );
    }

    /**
     * @return array{category: FinanceCategory, currency: string, credits: int, debits: int, lines: Collection<int, JournalTransaction>}
     */
    private function drawerData(JournalTransaction $record): array
    {
        $category = FinanceCategory::fromRow((string) $record->getAttribute('category'));

        return [
            'category' => $category,
            'currency' => $record->currency,
            'credits'  => (int) $record->getAttribute('sum_credits'),
            'debits'   => (int) $record->getAttribute('sum_debits'),
            'lines'    => $this->report()->groupsQuery($category)
                ->where('journal_transactions.currency', $record->currency)
                ->get(),
        ];
    }

    /**
     * Narrow the ledger to one group of a category and close the drawer.
     */
    public function filterToGroup(string $category, ?string $group): void
    {
        $this->dispatch('finance-filter', category: $category, group: $group);
        $this->unmountAction();
    }

    /**
     * The row's debits as a percentage of every debit in the same currency;
     * a dash when that currency has none.
     */
    private function shareOfCosts(JournalTransaction $record): string
    {
        $total = $this->reportTotals()[$record->currency]['debits'] ?? 0;

        if ($total === 0) {
            return '—';
        }

        return number_format((int) $record->getAttribute('sum_debits') / $total * 100, 1).'%';
    }
}
