<?php

declare(strict_types=1);

namespace App\Queries;

use App\Enums\FinanceCategory;
use App\Enums\JournalType;
use App\Models\Airline;
use App\Models\Journal;
use App\Models\JournalTransaction;
use App\Models\Pirep;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Flowframe\Trend\Trend;
use Illuminate\Contracts\Database\Query\Expression;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Single source of every airline-books number on the admin Finances page.
 *
 * Only airline journals are in scope, and periods are always bound on the
 * transaction `post_date` (never `created_at`) so recalculated PIREPs stay in
 * their original period. Amounts are integer cents and never summed across
 * currencies; a picked {@see $currency} narrows every number to that one.
 */
final readonly class FinanceReportQuery
{
    /**
     * @param array<int, int|string> $airlineIds Empty means every airline.
     * @param string|null            $currency   Null means every currency.
     */
    public function __construct(
        public CarbonInterface $start,
        public CarbonInterface $end,
        public array $airlineIds = [],
        public ?string $currency = null,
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
            ->when($this->currency !== null, fn (Builder $query) => $query->where('journal_transactions.currency', $this->currency))
            ->where('journal_transactions.post_date', '>=', $this->start->toDateString())
            ->where('journal_transactions.post_date', '<', CarbonImmutable::instance($this->end)->addDay()->toDateString());
    }

    /**
     * The currencies the period's rows were posted in, the VA currency first
     * and the rest alphabetically. Ignores {@see $currency}, so it lists what
     * there is to pick from.
     *
     * @return list<string>
     */
    public function currencies(): array
    {
        return new self($this->start, $this->end, $this->airlineIds)
            ->baseQuery()
            ->toBase()
            ->select(self::currencySelect())
            ->groupBy('journal_transactions.currency')
            ->orderByRaw('CASE WHEN journal_transactions.currency = ? THEN 0 ELSE 1 END', [(string) setting('units.currency')])
            ->orderBy('journal_transactions.currency')
            ->pluck('currency')
            ->map(fn (?string $currency): string => (string) $currency)
            ->values()
            ->all();
    }

    /**
     * @return array<string, array{credits: int, debits: int, net: int, count: int}> Keyed by currency, base currency first.
     */
    public function totals(): array
    {
        $rows = $this->baseQuery()
            ->toBase()
            ->select(self::currencySelect())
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
            $this->currency,
        );
    }

    /**
     * Cached journal balance per currency for the selected airlines and
     * currency (not period-bound).
     *
     * @return array<string, int>
     */
    public function balances(): array
    {
        $balances = Journal::query()
            ->toBase()
            ->where('type', JournalType::AIRLINE)
            ->where('morphed_type', Airline::class)
            ->when($this->airlineIds !== [], fn (QueryBuilder $query) => $query->whereIn('morphed_id', $this->airlineIds))
            ->when($this->currency !== null, fn (QueryBuilder $query) => $query->where('currency', $this->currency))
            ->groupBy('currency')
            ->selectRaw('currency, COALESCE(SUM(balance), 0) as total')
            ->pluck('total', 'currency')
            ->map(fn (int|float|string $total): int => (int) $total)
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
     * Trend's `dateColumn()` is used so buckets follow `post_date`. The column
     * stays unqualified: Trend's Postgres adapter quotes it whole, so
     * `journal_transactions.post_date` would become one unknown identifier
     * (`journals` has no `post_date`, so the bare name is unambiguous). The
     * base query's column list is cleared because Trend appends its own selects.
     * Weeks are not bucketed by Trend: its SQL week keys differ per driver and
     * do not match its ISO placeholders, so the daily series is folded into
     * Monday-aligned weeks here (the first one may start on `start`).
     *
     * @return array{labels: list<string>, credits: list<int>, debits: list<int>}
     */
    public function series(string $currency): array
    {
        $bucket = $this->bucket();

        $trend = function () use ($currency, $bucket): Trend {
            $start = CarbonImmutable::instance($this->start)->startOfDay();

            $trend = Trend::query(
                $this->baseQuery()->select([])->where('journal_transactions.currency', $currency)
            )
                ->dateColumn('post_date')
                // Stepping a month from day 29 to 31 overflows past a short month.
                ->between($bucket === 'month' ? $start->startOfMonth() : $start, CarbonImmutable::instance($this->end)->endOfDay());

            return $bucket === 'month' ? $trend->perMonth() : $trend->perDay();
        };

        $credits = $trend()->sum('journal_transactions.credit');
        $debits = $trend()->sum('journal_transactions.debit');

        /** @var array<string, array{credit: int, debit: int}> $buckets */
        $buckets = [];
        foreach ($credits as $index => $value) {
            $key = $bucket === 'week'
                ? max(
                    CarbonImmutable::createFromFormat('!Y-m-d', $value->date)->startOfWeek()->toDateString(),
                    $this->start->toDateString(),
                )
                : $value->date;

            $buckets[$key] ??= ['credit' => 0, 'debit' => 0];
            $buckets[$key]['credit'] += (int) $value->aggregate;
            $buckets[$key]['debit'] += (int) $debits[$index]->aggregate;
        }

        return [
            'labels'  => array_map(fn (string $key): string => $this->labelFor($bucket, $key), array_keys($buckets)),
            'credits' => array_column($buckets, 'credit'),
            'debits'  => array_column($buckets, 'debit'),
        ];
    }

    /**
     * Rows rolled up per finance category and currency, largest absolute net
     * first (ties by category, then currency). Returned as a builder (aliased `category`, `currency`,
     * `sum_credits`, `sum_debits`) so table widgets can use it directly.
     *
     * @return Builder<JournalTransaction>
     */
    public function categoriesQuery(): Builder
    {
        $case = $this->categoryCase();

        return $this->baseQuery()
            ->select([])
            ->selectRaw("{$case} as category")
            ->addSelect(self::currencySelect())
            ->selectRaw($this->rowKey($case, 'RTRIM(journal_transactions.currency)').' as id')
            ->selectRaw('COALESCE(SUM(journal_transactions.credit), 0) as sum_credits')
            ->selectRaw('COALESCE(SUM(journal_transactions.debit), 0) as sum_debits')
            ->groupByRaw($case)
            ->groupBy('journal_transactions.currency')
            // Grouping by the key too changes no group; it spares MySQL's
            // ONLY_FULL_GROUP_BY from matching a nested grouped expression.
            ->groupByRaw($this->rowKey($case, 'RTRIM(journal_transactions.currency)'))
            ->orderByRaw('ABS(COALESCE(SUM(journal_transactions.credit), 0) - COALESCE(SUM(journal_transactions.debit), 0)) desc')
            ->orderByRaw($case)
            ->orderBy('journal_transactions.currency');
    }

    /**
     * The same aggregates as {@see categoriesQuery()} per `transaction_group`
     * inside one category, ties broken by group then currency.
     *
     * @return Builder<JournalTransaction>
     */
    public function groupsQuery(FinanceCategory $category): Builder
    {
        return $this->baseQuery()
            ->select([])
            ->addSelect(['journal_transactions.transaction_group', self::currencySelect()])
            ->selectRaw('COALESCE(SUM(journal_transactions.credit), 0) as sum_credits')
            ->selectRaw('COALESCE(SUM(journal_transactions.debit), 0) as sum_debits')
            ->whereRaw($this->categoryCase().' = ?', [$category->value])
            ->groupBy('journal_transactions.transaction_group', 'journal_transactions.currency')
            ->orderByRaw('ABS(COALESCE(SUM(journal_transactions.credit), 0) - COALESCE(SUM(journal_transactions.debit), 0)) desc')
            ->orderBy('journal_transactions.transaction_group')
            ->orderBy('journal_transactions.currency');
    }

    /**
     * Ledger rows, newest first, optionally narrowed to a category, a
     * transaction group and/or a source model type.
     *
     * @return Builder<JournalTransaction>
     */
    public function transactionsQuery(?FinanceCategory $category = null, ?string $group = null, ?string $refType = null): Builder
    {
        return $this->baseQuery()
            ->with('journal.morphed')
            ->when($category instanceof FinanceCategory, fn (Builder $query) => $query->whereRaw($this->categoryCase().' = ?', [$category?->value]))
            ->when($group !== null, fn (Builder $query) => $query->where('journal_transactions.transaction_group', $group))
            ->when($refType !== null, fn (Builder $query) => $query->where('journal_transactions.ref_model_type', $refType))
            ->orderByDesc('journal_transactions.post_date')
            ->orderByDesc('journal_transactions.id');
    }

    /**
     * PIREP-sourced rows ranked by net per route or per aircraft, ties broken
     * by the group keys so paged rows keep their place.
     *
     * @param  string                      $dimension 'route' or 'aircraft'
     * @return Builder<JournalTransaction>
     *
     * @throws InvalidArgumentException For any other dimension.
     */
    public function profitabilityQuery(string $dimension): Builder
    {
        $keys = $this->profitabilityKeys($dimension);

        $query = $this->baseQuery()
            ->select([])
            ->where('journal_transactions.ref_model_type', Pirep::class)
            ->join('pireps', 'pireps.id', '=', 'journal_transactions.ref_model_id')
            ->when($dimension === 'aircraft', fn (Builder $query) => $query->join('aircraft', 'aircraft.id', '=', 'pireps.aircraft_id'))
            ->addSelect([...array_slice($keys, 0, -1), self::currencySelect()])
            ->selectRaw('COUNT(DISTINCT pireps.id) as flights')
            ->selectRaw('COALESCE(SUM(journal_transactions.credit), 0) as sum_credits')
            ->selectRaw('COALESCE(SUM(journal_transactions.debit), 0) as sum_debits')
            ->selectRaw('COALESCE(SUM(journal_transactions.credit), 0) - COALESCE(SUM(journal_transactions.debit), 0) as net')
            ->groupBy($keys)
            ->orderByRaw('COALESCE(SUM(journal_transactions.credit), 0) - COALESCE(SUM(journal_transactions.debit), 0) desc');

        return $this->orderByKeys($query, $keys);
    }

    /**
     * Re-sort a {@see profitabilityQuery()} by one of its aggregate aliases
     * (`flights` or `net`), keeping the group keys as tiebreakers.
     *
     * @param  Builder<JournalTransaction> $query
     * @return Builder<JournalTransaction>
     */
    public function orderProfitabilityBy(Builder $query, string $dimension, string $alias, string $direction): Builder
    {
        return $this->orderByKeys($query->reorder()->orderBy($alias, $direction), $this->profitabilityKeys($dimension));
    }

    /**
     * Airline-journal totals for one PIREP per currency (base currency
     * first). Not bound to the period or the airline selection.
     *
     * @return array<string, array{credits: int, debits: int, net: int}>
     */
    public static function pirepSummary(Pirep $pirep): array
    {
        $rows = JournalTransaction::query()
            ->toBase()
            ->join('journals', 'journals.id', '=', 'journal_transactions.journal_id')
            ->where('journals.type', JournalType::AIRLINE)
            ->where('journals.morphed_type', Airline::class)
            ->where('journal_transactions.ref_model_type', Pirep::class)
            ->where('journal_transactions.ref_model_id', $pirep->id)
            ->groupBy('journal_transactions.currency')
            ->select(self::currencySelect())
            ->selectRaw('COALESCE(SUM(journal_transactions.credit), 0) as credits')
            ->selectRaw('COALESCE(SUM(journal_transactions.debit), 0) as debits')
            ->get();

        $summary = [];
        foreach ($rows as $row) {
            $summary[(string) $row->currency] = [
                'credits' => (int) $row->credits,
                'debits'  => (int) $row->debits,
                'net'     => (int) $row->credits - (int) $row->debits,
            ];
        }

        return new self(now(), now())->baseCurrencyFirst($summary);
    }

    /**
     * The GROUP BY columns of a profitability dimension, currency last.
     *
     * @return list<string>
     *
     * @throws InvalidArgumentException For an unknown dimension.
     */
    private function profitabilityKeys(string $dimension): array
    {
        return [
            ...match ($dimension) {
                'route'    => ['pireps.dpt_airport_id', 'pireps.arr_airport_id'],
                'aircraft' => ['aircraft.id', 'aircraft.registration'],
                default    => throw new InvalidArgumentException("Unknown profitability dimension [{$dimension}]."),
            },
            'journal_transactions.currency',
        ];
    }

    /**
     * @param  Builder<JournalTransaction> $query
     * @param  list<string>                $keys
     * @return Builder<JournalTransaction>
     */
    private function orderByKeys(Builder $query, array $keys): Builder
    {
        foreach ($keys as $key) {
            $query->orderBy($key);
        }

        return $query;
    }

    /**
     * `journal_transactions.currency` is a `char(5)` column, which postgres
     * reads back blank-padded (`'USD  '`). Selecting it trimmed keeps row
     * values and currency-keyed arrays equal to the bare code on every
     * driver. GROUP BY and ORDER BY keep the raw column: the padding never
     * changes which rows group together or how they sort.
     */
    private static function currencySelect(): Expression
    {
        return DB::raw('RTRIM(journal_transactions.currency) as currency');
    }

    /**
     * `a|b` built in SQL and selected as `id`, so a grouped row has a primary
     * key. Filament builds a row action's record key from `getKey()`, and a
     * keyless row would mount the action without its record.
     */
    private function rowKey(string $first, string $second): string
    {
        return match (DB::connection()->getDriverName()) {
            'mysql', 'mariadb' => "CONCAT({$first}, '|', {$second})",
            default            => "({$first}) || '|' || {$second}",
        };
    }

    private function categoryCase(): string
    {
        return FinanceCategory::sqlCase('journal_transactions.tags', 'journal_transactions.transaction_group');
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

    /**
     * @param string $key `Y-m-d` for day and week (the Monday), `Y-m` for month.
     */
    private function labelFor(string $bucket, string $key): string
    {
        return $bucket === 'month'
            ? Carbon::createFromFormat('!Y-m', $key)->format('M Y')
            : Carbon::createFromFormat('!Y-m-d', $key)->format('M j');
    }
}
