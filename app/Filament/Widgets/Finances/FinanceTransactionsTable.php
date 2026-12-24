<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Finances;

use App\Enums\FinanceCategory;
use App\Filament\Concerns\BuildsFinanceReport;
use App\Filament\Concerns\HasFinanceMoneyColumns;
use App\Filament\Concerns\ReadsPageFilters;
use App\Filament\Pages\Finances;
use App\Filament\Resources\Expenses\ExpenseResource;
use App\Filament\Resources\Pireps\PirepResource;
use App\Models\Expense;
use App\Models\JournalTransaction;
use App\Models\Pirep;
use App\Queries\FinanceReportQuery;
use App\Services\ExportService;
use Filafly\Icons\Phosphor\Enums\Phosphor;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use League\Csv\CannotInsertRecord;
use League\Csv\EscapeFormula;
use Livewire\Attributes\On;
use Override;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Ledger of the period's airline-book transactions, newest first. The
 * category table narrows it through the `finance-filter` event; the CSV export
 * writes exactly the rows the filters leave.
 */
class FinanceTransactionsTable extends TableWidget
{
    use BuildsFinanceReport;
    use HasFinanceMoneyColumns;
    use ReadsPageFilters;

    protected static ?string $pollingInterval = null;

    protected int|string|array $columnSpan = 'full';

    /**
     * Ids of the PIREPs and expenses the page of rows still points at, keyed
     * by model class. Resolved with one query per type, once a request.
     *
     * @var array<class-string, array<string, true>>|null
     */
    private ?array $existingSources = null;

    #[Override]
    public static function canView(): bool
    {
        return Finances::canAccess();
    }

    #[Override]
    public function table(Table $table): Table
    {
        return $table
            ->query($this->ledgerQuery())
            ->heading(__('filament.finances.ledger_heading'))
            ->columns([
                TextColumn::make('post_date')
                    ->label(__('common.date'))
                    ->date(),

                TextColumn::make('airline')
                    ->label(__('common.airline'))
                    ->state(fn (JournalTransaction $record): ?string => $record->journal?->morphed?->name),

                TextColumn::make('category')
                    ->label(__('common.category'))
                    ->formatStateUsing(fn (string $state): string => FinanceCategory::fromRow($state)->getLabel())
                    ->icon(fn (string $state): string => FinanceCategory::fromRow($state)->getIcon()),

                TextColumn::make('transaction_group')
                    ->label(__('filament.finances.group'))
                    ->placeholder('—'),

                TextColumn::make('memo')
                    ->label(__('common.memo'))
                    ->wrap(),

                $this->moneyColumn('credit')
                    ->label(__('common.credit'))
                    ->formatStateUsing(fn (?int $state, JournalTransaction $record): string => $this->formatAmount($state, $record)),

                $this->moneyColumn('debit')
                    ->label(__('common.debit'))
                    ->formatStateUsing(fn (?int $state, JournalTransaction $record): string => $this->formatAmount($state, $record)),

                TextColumn::make('currency')
                    ->label(__('filament.finances.currency'))
                    ->visible(fn (): bool => $this->hasMultipleCurrencies()),

                TextColumn::make('source')
                    ->label(__('filament.finances.source'))
                    ->state(fn (JournalTransaction $record): string => $this->sourceLabel($record))
                    ->url(fn (JournalTransaction $record): ?string => $this->sourceUrl($record)),
            ])
            ->filters([
                SelectFilter::make('category')
                    ->label(__('common.category'))
                    ->options(collect(FinanceCategory::cases())->mapWithKeys(fn (FinanceCategory $case): array => [$case->value => $case->getLabel()])->all())
                    ->query(fn (Builder $query, array $data): Builder => filled($data['value'])
                        ? $query->whereRaw($this->categoryCase().' = ?', [$data['value']])
                        : $query),

                SelectFilter::make('transaction_group')
                    ->label(__('filament.finances.group'))
                    ->options(fn (): array => $this->groupOptions())
                    ->searchable()
                    ->query(fn (Builder $query, array $data): Builder => filled($data['value'])
                        ? $query->where('journal_transactions.transaction_group', $data['value'])
                        : $query),

                SelectFilter::make('ref_model_type')
                    ->label(__('filament.finances.source'))
                    ->options([
                        Pirep::class   => __('filament.finances.source_type.pirep'),
                        Expense::class => __('filament.finances.source_type.expense'),
                        'other'        => __('filament.finances.source_type.other'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                        null    => $query,
                        'other' => $query->where(fn (Builder $inner): Builder => $inner
                            ->whereNull('journal_transactions.ref_model_type')
                            ->orWhereNotIn('journal_transactions.ref_model_type', [Pirep::class, Expense::class])),
                        default => $query->where('journal_transactions.ref_model_type', $data['value']),
                    }),
            ])
            ->headerActions([
                Action::make('exportCsv')
                    ->label(__('filament.finances.export_csv'))
                    ->icon(Phosphor::DownloadSimpleLight)
                    ->action(fn (): BinaryFileResponse => $this->exportCsv()),
            ])
            ->paginated([25, 50, 100]);
    }

    /**
     * Apply the category (and optionally group) picked in the category table.
     * A null clears that filter.
     */
    #[On('finance-filter')]
    public function applyFinanceFilter(?string $category = null, ?string $group = null): void
    {
        $this->tableFilters['category']['value'] = $category;
        $this->tableFilters['transaction_group']['value'] = $group;

        $this->updatedTableFilters();
    }

    /**
     * Every ledger row of the period plus its category, so the table and the
     * export share one query.
     *
     * @return Builder<JournalTransaction>
     */
    private function ledgerQuery(): Builder
    {
        return new FinanceReportQuery(
            $this->filterStartDate(),
            $this->filterEndDate(),
            $this->filterAirlines(),
            $this->filterCurrency(),
        )->transactionsQuery()->selectRaw($this->categoryCase().' as category');
    }

    private function categoryCase(): string
    {
        return FinanceCategory::sqlCase('journal_transactions.tags', 'journal_transactions.transaction_group');
    }

    /**
     * Distinct transaction groups of the period, for the group filter.
     *
     * @return array<string, string>
     */
    private function groupOptions(): array
    {
        $groups = $this->ledgerQuery()
            ->toBase()
            ->reorder()
            ->select('journal_transactions.transaction_group')
            ->whereNotNull('journal_transactions.transaction_group')
            ->distinct()
            ->orderBy('journal_transactions.transaction_group')
            ->pluck('transaction_group')
            ->all();

        return array_combine($groups, $groups);
    }

    private function formatAmount(?int $cents, JournalTransaction $record): string
    {
        return $cents ? money($cents, $record->currency)->format() : '—';
    }

    private function sourceLabel(JournalTransaction $record): string
    {
        if (!$this->sourceExists($record)) {
            return '—';
        }

        return __($record->ref_model_type === Pirep::class
            ? 'filament.finances.source_type.pirep'
            : 'filament.finances.source_type.expense');
    }

    private function sourceUrl(JournalTransaction $record): ?string
    {
        if (!$this->sourceExists($record)) {
            return null;
        }

        return $record->ref_model_type === Pirep::class
            ? PirepResource::getUrl('view', ['record' => $record->ref_model_id])
            : ExpenseResource::getUrl('index');
    }

    /**
     * Whether the PIREP or expense a row references still exists. A deleted
     * source leaves the memo as the only trace, with no link.
     */
    private function sourceExists(JournalTransaction $record): bool
    {
        $this->existingSources ??= $this->resolveExistingSources();

        return isset($this->existingSources[$record->ref_model_type][$record->ref_model_id]);
    }

    /**
     * @return array<class-string, array<string, true>>
     */
    private function resolveExistingSources(): array
    {
        $rows = $this->getTableRecords();
        $existing = [];

        foreach ([Pirep::class, Expense::class] as $model) {
            $ids = $rows->where('ref_model_type', $model)->pluck('ref_model_id')->filter()->unique()->all();

            if ($ids === []) {
                continue;
            }

            foreach ($model::query()->whereKey($ids)->pluck('id') as $id) {
                $existing[$model][(string) $id] = true;
            }
        }

        return $existing;
    }

    /**
     * Stream the filtered ledger to a CSV download, amounts in major units.
     *
     * @throws CannotInsertRecord
     */
    private function exportCsv(): BinaryFileResponse
    {
        // Unique name so two exports in the same second can't truncate each other.
        $path = storage_path('app/import/finance-transactions-'.now()->format('Ymd-His').'-'.Str::uuid().'.csv');
        Storage::makeDirectory('import');

        $writer = app(ExportService::class)->openCsv($path);
        $writer->insertOne([
            __('common.date'),
            __('common.airline'),
            __('common.category'),
            __('filament.finances.group'),
            __('common.memo'),
            __('common.credit'),
            __('common.debit'),
            __('filament.finances.currency'),
        ]);

        $escape = new EscapeFormula();

        foreach ($this->getFilteredTableQuery()->lazy(5000) as $transaction) {
            /** @var JournalTransaction $transaction */
            $writer->insertOne([
                $transaction->post_date->toDateString(),
                // Text cells only: it also quotes a leading "-", and Postgres and SQLite allow negative amounts.
                ...$escape->escapeRecord([
                    $transaction->journal?->morphed?->name,
                    FinanceCategory::fromRow((string) $transaction->getAttribute('category'))->getLabel(),
                    $transaction->transaction_group,
                    $transaction->memo,
                ]),
                $this->majorUnits($transaction->credit, $transaction->currency),
                $this->majorUnits($transaction->debit, $transaction->currency),
                // A `char(5)` column, which postgres reads back blank-padded.
                rtrim($transaction->currency),
            ]);
        }

        return response()
            ->download($path, 'finance-transactions.csv', ['content-type' => 'text/csv'])
            ->deleteFileAfterSend(true);
    }

    private function majorUnits(?int $cents, string $currency): string
    {
        $money = money($cents ?? 0, $currency);

        return number_format($money->getValue(), $money->getCurrency()->getPrecision(), '.', '');
    }
}
