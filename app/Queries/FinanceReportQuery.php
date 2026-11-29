<?php

declare(strict_types=1);

namespace App\Queries;

use App\Enums\JournalType;
use App\Models\Airline;
use App\Models\Journal;
use App\Models\JournalTransaction;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Flowframe\Trend\Trend;
use Illuminate\Database\Eloquent\Builder;

/**
 * Single source of every airline-books number on the admin Finances page.
 *
 * Only airline journals are in scope, and periods are always bound on the
 * transaction `post_date` (never `created_at`) so recalculated PIREPs stay in
 * their original period. Amounts are integer cents and never summed across
 * currencies.
 */
final readonly class FinanceReportQuery
{
    /**
     * @param array<int, int|string> $airlineIds Empty means every airline.
     */
    public function __construct(
        public CarbonInterface $start,
        public CarbonInterface $end,
        public array $airlineIds = [],
    ) {}

    /**
     * Airline-journal transactions posted inside the period (inclusive). The
     * end bound is "before the next day" so a datetime `post_date` (SQLite)
     * on the last day is still included. Unordered, so callers can safely add
     * their own GROUP BY.
     *
     * @return Builder<JournalTransaction>
     */
    public function baseQuery(): Builder
    {
        return JournalTransaction::query()
            ->select('journal_transactions.*')
            ->join('journals', 'journals.id', '=', 'journal_transactions.journal_id')
            ->where('journals.type', JournalType::AIRLINE)
            ->where('journals.morphed_type', Airline::class)
            ->when($this->airlineIds !== [], fn (Builder $query) => $query->whereIn('journals.morphed_id', $this->airlineIds))
            ->where('journal_transactions.post_date', '>=', $this->start->toDateString())
            ->where('journal_transactions.post_date', '<', CarbonImmutable::instance($this->end)->addDay()->toDateString());
    }

    /**
     * @return array<string, array{credits: int, debits: int, net: int, count: int}> Keyed by currency, base currency first.
     */
    public function totals(): array
    {
        $rows = $this->baseQuery()
            ->toBase()
            ->select('journal_transactions.currency')
            ->selectRaw('COALESCE(SUM(journal_transactions.credit), 0) as credits')
            ->selectRaw('COALESCE(SUM(journal_transactions.debit), 0) as debits')
            ->selectRaw('COUNT(*) as aggregate_count')
            ->groupBy('journal_transactions.currency')
            ->get();

        $totals = [];
        foreach ($rows as $row) {
            $totals[(string) $row->currency] = [
                'credits' => (int) $row->credits,
                'debits'  => (int) $row->debits,
                'net'     => (int) $row->credits - (int) $row->debits,
                'count'   => (int) $row->aggregate_count,
            ];
        }

        return $this->baseCurrencyFirst($totals);
    }

    /**
     * The period of equal length that ends the day before this one starts.
     */
    public function previousPeriod(): self
    {
        $start = CarbonImmutable::instance($this->start)->startOfDay();
        $days = $this->lengthInDays();

        return new self(
            $start->subDays($days),
            $start->subDay(),
            $this->airlineIds,
        );
    }

    /**
     * Cached journal balance per currency for the selected airlines (not period-bound).
     *
     * @return array<string, int>
     */
    public function balances(): array
    {
        $balances = Journal::query()
            ->toBase()
            ->where('type', JournalType::AIRLINE)
            ->where('morphed_type', Airline::class)
            ->when($this->airlineIds !== [], fn ($query) => $query->whereIn('morphed_id', $this->airlineIds))
            ->groupBy('currency')
            ->selectRaw('currency, COALESCE(SUM(balance), 0) as total')
            ->pluck('total', 'currency')
            ->map(fn ($total): int => (int) $total)
            ->all();

        return $this->baseCurrencyFirst($balances);
    }

    /**
     * Bucket size for charts, picked from the length of the range.
     *
     * @return 'day'|'week'|'month'
     */
    public function bucket(): string
    {
        return match (true) {
            $this->lengthInDays() <= 31  => 'day',
            $this->lengthInDays() <= 120 => 'week',
            default                      => 'month',
        };
    }

    /**
     * Credits and debits per bucket for one currency, gaps filled with zeros.
     *
     * Trend's `dateColumn()` is used so buckets follow `post_date`. The base
     * query's column list is cleared because Trend appends its own selects.
     *
     * @return array{labels: list<string>, credits: list<int>, debits: list<int>}
     */
    public function series(string $currency): array
    {
        $bucket = $this->bucket();

        $trend = function () use ($currency, $bucket): Trend {
            $trend = Trend::query(
                $this->baseQuery()->select([])->where('journal_transactions.currency', $currency)
            )
                ->dateColumn('journal_transactions.post_date')
                ->between(CarbonImmutable::instance($this->start)->startOfDay(), CarbonImmutable::instance($this->end)->endOfDay());

            return match ($bucket) {
                'day'   => $trend->perDay(),
                'week'  => $trend->perWeek(),
                default => $trend->perMonth(),
            };
        };

        $credits = $trend()->sum('journal_transactions.credit');
        $debits = $trend()->sum('journal_transactions.debit');

        return [
            'labels'  => $credits->map(fn ($value): string => $this->labelFor($bucket, $value->date))->values()->all(),
            'credits' => $credits->map(fn ($value): int => (int) $value->aggregate)->values()->all(),
            'debits'  => $debits->map(fn ($value): int => (int) $value->aggregate)->values()->all(),
        ];
    }

    private function lengthInDays(): int
    {
        return (int) CarbonImmutable::instance($this->start)->startOfDay()
            ->diffInDays(CarbonImmutable::instance($this->end)->startOfDay(), true) + 1;
    }

    /**
     * @template T of int|array<string, int>
     *
     * @param  array<string, T> $byCurrency
     * @return array<string, T>
     */
    private function baseCurrencyFirst(array $byCurrency): array
    {
        $base = (string) setting('units.currency');

        if (!array_key_exists($base, $byCurrency)) {
            return $byCurrency;
        }

        return [$base => $byCurrency[$base]] + $byCurrency;
    }

    private function labelFor(string $bucket, string $key): string
    {
        return match ($bucket) {
            'day'   => Carbon::createFromFormat('!Y-m-d', $key)->format('M j'),
            'week'  => $this->weekStart($key)->format('M j'),
            default => Carbon::createFromFormat('!Y-m', $key)->format('M Y'),
        };
    }

    /**
     * Trend keys weeks as `Y-W`.
     */
    private function weekStart(string $key): Carbon
    {
        [$year, $week] = array_map(intval(...), explode('-', $key));

        return Carbon::now()->setISODate($year, $week)->startOfDay();
    }
}
