<?php

declare(strict_types=1);

use App\Models\Airline;
use App\Models\User;
use App\Queries\FinanceReportQuery;
use Carbon\Carbon;
use Flowframe\Trend\Adapters\MySqlAdapter;
use Flowframe\Trend\Adapters\PgsqlAdapter;
use Flowframe\Trend\Adapters\SqliteAdapter;
use Illuminate\Support\Facades\DB;

it('bounds the period on post_date, not created_at', function (): void {
    $airline = Airline::factory()->create();
    // recalculated row: created today, posted last year
    financeTx($airline->journal, ['credit' => 1000, 'post_date' => now()->subYear()->toDateString(), 'created_at' => now()]);
    financeTx($airline->journal, ['credit' => 500, 'debit' => 200]);

    $totals = new FinanceReportQuery(now()->startOfMonth(), now())->totals();

    expect($totals['USD'])->toMatchArray(['credits' => 500, 'debits' => 200, 'net' => 300, 'count' => 1]);
});

it('includes rows on the first and last day of the period', function (): void {
    $airline = Airline::factory()->create();
    financeTx($airline->journal, ['credit' => 100, 'post_date' => '2026-03-01']);
    financeTx($airline->journal, ['credit' => 10, 'post_date' => '2026-03-31']);
    financeTx($airline->journal, ['credit' => 1, 'post_date' => '2026-02-28']);
    financeTx($airline->journal, ['credit' => 1, 'post_date' => '2026-04-01']);

    $totals = new FinanceReportQuery(Carbon::parse('2026-03-01'), Carbon::parse('2026-03-31 23:59:59'))->totals();

    expect($totals['USD'])->toMatchArray(['credits' => 110, 'count' => 2]);
});

it('counts every airline when none is selected, and only the picked ones otherwise', function (): void {
    $first = Airline::factory()->create();
    $second = Airline::factory()->create();
    financeTx($first->journal, ['credit' => 100]);
    financeTx($second->journal, ['credit' => 40]);

    expect(new FinanceReportQuery(now()->startOfMonth(), now())->totals()['USD']['credits'])->toBe(140)
        ->and(new FinanceReportQuery(now()->startOfMonth(), now(), [$second->id])->totals()['USD']['credits'])->toBe(40);
});

it('ignores user (pilot) journal rows', function (): void {
    $airline = Airline::factory()->create();
    $user = User::factory()->create();
    financeTx($airline->journal, ['credit' => 100]);
    financeTx($user->journal, ['credit' => 999]);

    expect(new FinanceReportQuery(now()->startOfMonth(), now())->totals()['USD']['credits'])->toBe(100);
});

it('keeps currencies apart with the base currency first', function (): void {
    $usd = Airline::factory()->create();
    $eur = Airline::factory()->create();
    $eur->journal->update(['currency' => 'EUR']);
    financeTx($eur->journal, ['credit' => 700, 'currency' => 'EUR']);
    financeTx($usd->journal, ['credit' => 1000]);

    $totals = new FinanceReportQuery(now()->startOfMonth(), now())->totals();

    expect(array_keys($totals))->toBe([setting('units.currency'), 'EUR'])
        ->and($totals['USD']['credits'])->toBe(1000)
        ->and($totals['EUR']['credits'])->toBe(700);
});

it('returns an empty array when there are no rows', function (): void {
    expect(new FinanceReportQuery(now()->startOfMonth(), now())->totals())->toBe([]);
});

it('builds the previous period of equal length', function (): void {
    $previous = new FinanceReportQuery(Carbon::parse('2026-03-01'), Carbon::parse('2026-03-31'), [3])->previousPeriod();

    expect($previous->start->toDateString())->toBe('2026-01-29')
        ->and($previous->end->toDateString())->toBe('2026-02-28')
        ->and($previous->airlineIds)->toBe([3]);
});

it('sums the cached balance of the selected airlines per currency', function (): void {
    $first = Airline::factory()->create();
    $second = Airline::factory()->create();
    $third = Airline::factory()->create();
    $third->journal->update(['currency' => 'EUR']);

    $first->journal->update(['balance' => 1000]);
    $second->journal->update(['balance' => 250]);
    $third->journal->update(['balance' => 77]);
    User::factory()->create()->journal->update(['balance' => 5000]);

    expect(new FinanceReportQuery(now()->startOfMonth(), now())->balances())->toBe(['USD' => 1250, 'EUR' => 77])
        ->and(new FinanceReportQuery(now()->startOfMonth(), now(), [$second->id])->balances())->toBe(['USD' => 250]);
});

it('totals only the picked currency', function (): void {
    $airline = Airline::factory()->create();
    financeTx($airline->journal, ['credit' => 1000]);
    financeTx($airline->journal, ['credit' => 700, 'debit' => 200, 'currency' => 'EUR']);

    $report = new FinanceReportQuery(now()->startOfMonth(), now(), [], 'EUR');

    expect($report->totals())->toBe(['EUR' => ['credits' => 700, 'debits' => 200, 'net' => 500, 'count' => 1]])
        ->and($report->previousPeriod()->currency)->toBe('EUR');
});

it('sums the balance of the picked currency only', function (): void {
    $usd = Airline::factory()->create();
    $eur = Airline::factory()->create();
    $usd->journal->update(['balance' => 1000]);
    $eur->journal->update(['balance' => 77, 'currency' => 'EUR']);

    expect(new FinanceReportQuery(now()->startOfMonth(), now(), [], 'EUR')->balances())->toBe(['EUR' => 77]);
});

it('lists the currencies of the period, the VA currency first and the rest alphabetically', function (): void {
    $airline = Airline::factory()->create();
    financeTx($airline->journal, ['credit' => 1, 'currency' => 'GBP']);
    financeTx($airline->journal, ['credit' => 1, 'currency' => 'EUR']);
    financeTx($airline->journal, ['credit' => 1, 'currency' => 'EUR']);
    financeTx($airline->journal, ['credit' => 1]);
    financeTx($airline->journal, ['credit' => 1, 'currency' => 'CHF', 'post_date' => now()->subYear()->toDateString()]);

    expect(new FinanceReportQuery(now()->startOfMonth(), now())->currencies())->toBe(['USD', 'EUR', 'GBP'])
        ->and(new FinanceReportQuery(now()->startOfMonth(), now(), [], 'EUR')->currencies())->toBe(['USD', 'EUR', 'GBP'])
        ->and(new FinanceReportQuery(now()->startOfMonth(), now(), [Airline::factory()->create()->id])->currencies())->toBe([]);
});

it('picks day, week or month buckets from the range length', function (): void {
    $start = Carbon::parse('2026-01-01');

    expect(new FinanceReportQuery($start, $start->copy()->addDays(30))->bucket())->toBe('day')
        ->and(new FinanceReportQuery($start, $start->copy()->addDays(31))->bucket())->toBe('week')
        ->and(new FinanceReportQuery($start, $start->copy()->addDays(119))->bucket())->toBe('week')
        ->and(new FinanceReportQuery($start, $start->copy()->addDays(120))->bucket())->toBe('month');
});

it('returns a credits and debits series per bucket for one currency', function (): void {
    $airline = Airline::factory()->create();
    financeTx($airline->journal, ['credit' => 100, 'post_date' => '2026-03-01']);
    financeTx($airline->journal, ['credit' => 50, 'debit' => 20, 'post_date' => '2026-03-03']);
    financeTx($airline->journal, ['credit' => 999, 'currency' => 'EUR', 'post_date' => '2026-03-03']);

    $series = new FinanceReportQuery(Carbon::parse('2026-03-01'), Carbon::parse('2026-03-04'))->series('USD');

    expect($series['labels'])->toBe(['Mar 1', 'Mar 2', 'Mar 3', 'Mar 4'])
        ->and($series['credits'])->toBe([100, 0, 50, 0])
        ->and($series['debits'])->toBe([0, 0, 20, 0]);
});

it('folds a weekly series into Monday-aligned weeks', function (): void {
    $airline = Airline::factory()->create();
    financeTx($airline->journal, ['credit' => 100, 'debit' => 30, 'post_date' => '2026-03-10']); // Tuesday
    financeTx($airline->journal, ['credit' => 7, 'post_date' => '2026-03-02']); // Monday of same week
    financeTx($airline->journal, ['credit' => 5, 'post_date' => '2026-03-01']); // Sunday, partial first week

    $weeks = new FinanceReportQuery(Carbon::parse('2026-03-01'), Carbon::parse('2026-04-15'))->series('USD');

    expect($weeks['labels'][0])->toBe('Mar 1')
        ->and($weeks['labels'][1])->toBe('Mar 2')
        ->and($weeks['labels'][2])->toBe('Mar 9')
        ->and($weeks['labels'])->toHaveCount(8)
        ->and($weeks['credits'][0])->toBe(5)
        ->and($weeks['credits'][1])->toBe(7)
        ->and($weeks['credits'][2])->toBe(100)
        ->and($weeks['debits'][2])->toBe(30)
        ->and(array_sum($weeks['credits']))->toBe(112);
});

it('keeps an ISO week together across a year boundary', function (): void {
    $airline = Airline::factory()->create();
    financeTx($airline->journal, ['credit' => 10, 'post_date' => '2025-12-30']);
    financeTx($airline->journal, ['credit' => 4, 'post_date' => '2026-01-02']);

    $weeks = new FinanceReportQuery(Carbon::parse('2025-12-15'), Carbon::parse('2026-02-10'))->series('USD');
    $index = array_search('Dec 29', $weeks['labels'], true);

    expect($weeks['labels'][0])->toBe('Dec 15')
        ->and($index)->not->toBeFalse()
        ->and($weeks['credits'][$index])->toBe(14)
        ->and(array_sum($weeks['credits']))->toBe(14);
});

it('builds a month series with readable labels', function (): void {
    $airline = Airline::factory()->create();
    financeTx($airline->journal, ['credit' => 100, 'post_date' => '2026-03-10']);

    $months = new FinanceReportQuery(Carbon::parse('2026-01-01'), Carbon::parse('2026-06-30'))->series('USD');

    expect($months['labels'])->toBe(['Jan 2026', 'Feb 2026', 'Mar 2026', 'Apr 2026', 'May 2026', 'Jun 2026'])
        ->and($months['credits'])->toBe([0, 0, 100, 0, 0, 0]);
});

it('buckets on an unqualified post_date so the Postgres to_char() identifier resolves', function (): void {
    $airline = Airline::factory()->create();
    financeTx($airline->journal, ['credit' => 100, 'post_date' => '2026-03-10']);

    $adapter = match (DB::connection()->getDriverName()) {
        'mysql', 'mariadb' => new MySqlAdapter(),
        'pgsql'            => new PgsqlAdapter(),
        default            => new SqliteAdapter(),
    };
    $bucket = $adapter->format('post_date', 'day');

    DB::enableQueryLog();
    new FinanceReportQuery(Carbon::parse('2026-03-01'), Carbon::parse('2026-03-31'))->series('USD');
    $trendSql = collect(DB::getQueryLog())->pluck('query')->first(fn (string $sql): bool => str_contains($sql, $bucket));

    // Trend's Postgres adapter wraps the column in one pair of quotes, so a
    // qualified name would become the single identifier "table.column".
    expect($trendSql)->toBeString()
        ->and(new PgsqlAdapter()->format('post_date', 'day'))->toBe("to_char(\"post_date\", 'YYYY-MM-DD')");
});

it('keeps an empty short month when the range starts late in a month', function (): void {
    $airline = Airline::factory()->create();
    financeTx($airline->journal, ['credit' => 999, 'post_date' => '2026-01-30']); // before the range
    financeTx($airline->journal, ['credit' => 100, 'post_date' => '2026-03-10']);

    $months = new FinanceReportQuery(Carbon::parse('2026-01-31'), Carbon::parse('2026-05-31'))->series('USD');

    expect($months['labels'])->toBe(['Jan 2026', 'Feb 2026', 'Mar 2026', 'Apr 2026', 'May 2026'])
        ->and($months['credits'])->toBe([0, 0, 100, 0, 0]);
});
