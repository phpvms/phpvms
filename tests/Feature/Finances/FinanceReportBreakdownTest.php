<?php

declare(strict_types=1);

use App\Enums\FinanceCategory;
use App\Models\Airline;
use App\Models\Pirep;
use App\Models\User;
use App\Queries\FinanceReportQuery;
use Illuminate\Database\Eloquent\Builder;

function breakdownQuery(): FinanceReportQuery
{
    return new FinanceReportQuery(now()->startOfMonth(), now());
}

/**
 * Zero is stored as NULL, the shape JournalService::post() writes for the missing side.
 */
function financePirepTx(Pirep $pirep, int $credit, int $debit): void
{
    financeTx(Airline::find($pirep->airline_id)->journal, [
        'credit'         => $credit ?: null,
        'debit'          => $debit ?: null,
        'ref_model_type' => Pirep::class,
        'ref_model_id'   => $pirep->id,
    ]);
}

it('rolls rows up by category and currency, largest net first', function (): void {
    $airline = Airline::factory()->create();
    financeTx($airline->journal, ['credit' => 1000, 'tags' => 'fare']);
    financeTx($airline->journal, ['credit' => 500, 'tags' => 'fare']);
    financeTx($airline->journal, ['debit' => 2000, 'tags' => 'fuel']);
    financeTx($airline->journal, ['credit' => 100, 'tags' => 'fare', 'currency' => 'EUR']);

    $rows = breakdownQuery()->categoriesQuery()->get();

    expect($rows)->toHaveCount(3)
        ->and($rows[0]->getAttribute('category'))->toBe('fuel')
        ->and((int) $rows[0]->getAttribute('sum_debits'))->toBe(2000)
        ->and($rows[1]->getAttribute('category'))->toBe('fares')
        ->and($rows[1]->getAttribute('currency'))->toBe('USD')
        ->and((int) $rows[1]->getAttribute('sum_credits'))->toBe(1500)
        ->and((int) $rows[1]->getAttribute('sum_debits'))->toBe(0)
        ->and($rows[2]->getAttribute('currency'))->toBe('EUR');
});

it('sorts one-sided categories by absolute net', function (): void {
    $airline = Airline::factory()->create();
    financeTx($airline->journal, ['credit' => 1500, 'tags' => 'fare']);
    financeTx($airline->journal, ['debit' => 2000, 'tags' => 'fuel']);
    financeTx($airline->journal, ['credit' => 3000, 'tags' => 'additional-sales']);
    financeTx($airline->journal, ['debit' => 500, 'tags' => 'airport']);

    $rows = breakdownQuery()->categoriesQuery()->get();

    expect($rows->pluck('category')->all())->toBe(['ancillary', 'fuel', 'fares', 'airport_fees']);
});

it('lists the groups inside one category', function (): void {
    $airline = Airline::factory()->create();
    financeTx($airline->journal, ['debit' => 300, 'tags' => 'airport', 'transaction_group' => 'Airport: KJFK']);
    financeTx($airline->journal, ['debit' => 200, 'tags' => 'airport', 'transaction_group' => 'Airport: EGLL']);
    financeTx($airline->journal, ['debit' => 900, 'tags' => 'fuel', 'transaction_group' => 'Fuel']);

    $rows = breakdownQuery()->groupsQuery(FinanceCategory::AirportFees)->get();

    expect($rows->pluck('transaction_group')->all())->toBe(['Airport: KJFK', 'Airport: EGLL'])
        ->and((int) $rows[0]->getAttribute('sum_debits'))->toBe(300);
});

it('filters transactions by category, group and source type', function (): void {
    $airline = Airline::factory()->create();
    financeTx($airline->journal, ['debit' => 300, 'tags' => 'airport', 'transaction_group' => 'Airport: KJFK', 'ref_model_type' => Pirep::class]);
    financeTx($airline->journal, ['debit' => 200, 'tags' => 'airport', 'transaction_group' => 'Airport: EGLL']);
    financeTx($airline->journal, ['debit' => 900, 'tags' => 'fuel', 'transaction_group' => 'Fuel']);

    $query = breakdownQuery();

    expect($query->transactionsQuery()->count())->toBe(3)
        ->and($query->transactionsQuery(FinanceCategory::AirportFees)->count())->toBe(2)
        ->and($query->transactionsQuery(FinanceCategory::AirportFees, 'Airport: EGLL')->count())->toBe(1)
        ->and($query->transactionsQuery(refType: Pirep::class)->count())->toBe(1)
        ->and($query->transactionsQuery(FinanceCategory::Fuel, refType: Pirep::class)->count())->toBe(0);
});

it('ranks routes by net with a flight count', function (): void {
    $outbound = [
        Pirep::factory()->create(['dpt_airport_id' => 'KJFK', 'arr_airport_id' => 'EGLL']),
        Pirep::factory()->create(['dpt_airport_id' => 'KJFK', 'arr_airport_id' => 'EGLL']),
    ];
    $inbound = Pirep::factory()->create(['dpt_airport_id' => 'EGLL', 'arr_airport_id' => 'KJFK']);

    foreach ($outbound as $pirep) {
        financePirepTx($pirep, 500, 0);
        financePirepTx($pirep, 0, 200);
    }

    financePirepTx($inbound, 0, 50);

    $rows = breakdownQuery()->profitabilityQuery('route')->get();

    expect($rows)->toHaveCount(2)
        ->and($rows[0]->getAttribute('dpt_airport_id'))->toBe('KJFK')
        ->and($rows[0]->getAttribute('arr_airport_id'))->toBe('EGLL')
        ->and((int) $rows[0]->getAttribute('flights'))->toBe(2)
        ->and((int) $rows[0]->getAttribute('net'))->toBe(600)
        ->and((int) $rows[1]->getAttribute('net'))->toBe(-50);
});

it('ranks aircraft by net', function (): void {
    $good = Pirep::factory()->create();
    $bad = Pirep::factory()->create();
    financePirepTx($good, 900, 100);
    financePirepTx($bad, 0, 300);

    $rows = breakdownQuery()->profitabilityQuery('aircraft')->get();

    expect($rows)->toHaveCount(2)
        ->and($rows[0]->getAttribute('registration'))->toBe($good->aircraft->registration)
        ->and((int) $rows[0]->getAttribute('flights'))->toBe(1)
        ->and((int) $rows[0]->getAttribute('net'))->toBe(800)
        ->and((int) $rows[1]->getAttribute('net'))->toBe(-300);
});

it('breaks ties on the group keys so paged rows keep their place', function (): void {
    $query = breakdownQuery();
    $routeKeys = '"pireps"."dpt_airport_id" asc, "pireps"."arr_airport_id" asc, "journal_transactions"."currency" asc';

    /** MySQL and MariaDB quote identifiers with backticks, the other grammars with double quotes. */
    $sql = fn (Builder $builder): string => str_replace('`', '"', $builder->toSql());

    expect($sql($query->categoriesQuery()))->toEndWith('END, "journal_transactions"."currency" asc')
        ->and($sql($query->groupsQuery(FinanceCategory::Fuel)))->toEndWith('desc, "journal_transactions"."transaction_group" asc, "journal_transactions"."currency" asc')
        ->and($sql($query->profitabilityQuery('route')))->toEndWith("desc, {$routeKeys}")
        ->and($sql($query->profitabilityQuery('aircraft')))->toEndWith('desc, "aircraft"."id" asc, "aircraft"."registration" asc, "journal_transactions"."currency" asc')
        ->and($sql($query->orderProfitabilityBy($query->profitabilityQuery('route'), 'route', 'flights', 'desc')))->toEndWith("order by \"flights\" desc, {$routeKeys}");
});

it('reads a blank-padded currency back trimmed, as postgres returns char(5)', function (): void {
    $pirep = Pirep::factory()->create();
    financeTx(Airline::find($pirep->airline_id)->journal, [
        'credit'         => 500,
        'tags'           => 'fare',
        'currency'       => 'USD  ',
        'ref_model_type' => Pirep::class,
        'ref_model_id'   => $pirep->id,
    ]);

    $query = breakdownQuery();

    expect($query->currencies())->toBe(['USD'])
        ->and(array_keys($query->totals()))->toBe(['USD'])
        ->and($query->categoriesQuery()->first()->currency)->toBe('USD')
        ->and($query->groupsQuery(FinanceCategory::Fares)->first()->currency)->toBe('USD')
        ->and($query->profitabilityQuery('route')->first()->currency)->toBe('USD')
        ->and($query->profitabilityQuery('aircraft')->first()->currency)->toBe('USD')
        ->and(array_keys(FinanceReportQuery::pirepSummary($pirep)))->toBe(['USD']);
});

it('rejects an unknown profitability dimension', function (): void {
    breakdownQuery()->profitabilityQuery('pilot');
})->throws(InvalidArgumentException::class);

it('summarises a PIREP from the airline journal only', function (): void {
    $pirep = Pirep::factory()->create();
    $airline = Airline::find($pirep->airline_id);
    $user = User::find($pirep->user_id);

    financePirepTx($pirep, 400, 0);
    financeTx($airline->journal, ['debit' => 100, 'ref_model_type' => Pirep::class, 'ref_model_id' => $pirep->id, 'post_date' => now()->subYear()->toDateString()]);
    financeTx($user->journal, ['credit' => 100, 'ref_model_type' => Pirep::class, 'ref_model_id' => $pirep->id]);
    financeTx($airline->journal, ['credit' => 7, 'currency' => 'EUR', 'ref_model_type' => Pirep::class, 'ref_model_id' => $pirep->id]);

    $summary = FinanceReportQuery::pirepSummary($pirep);

    expect(array_keys($summary))->toBe(['USD', 'EUR'])
        ->and($summary['USD'])->toBe(['credits' => 400, 'debits' => 100, 'net' => 300])
        ->and($summary['EUR']['credits'])->toBe(7);
});
