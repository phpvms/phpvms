<?php

declare(strict_types=1);

namespace App\Queries;

use App\Enums\JournalType;
use App\Models\JournalTransaction;
use App\Models\Pirep;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

/**
 * The pilots' books: every user that has a journal, with the whole-account
 * balance and what moved on the journal in the period.
 *
 * Pilots can fly for several airlines, so the airline selection narrows the
 * money (only PIREP rows of the picked airlines count), never the pilots, and
 * the balance is always the whole account. Periods bind on `post_date`.
 */
final readonly class PilotFinanceQuery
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
     * @return Builder<User>
     */
    public function query(): Builder
    {
        return User::query()
            ->select('users.*')
            ->join('journals', function ($join): void {
                $join->on('journals.morphed_id', '=', 'users.id')
                    ->where('journals.type', JournalType::USER)
                    ->where('journals.morphed_type', User::class);
            })
            ->addSelect('journals.balance as balance', 'journals.currency as currency')
            ->selectSub($this->periodSubquery('COALESCE(SUM(journal_transactions.credit), 0)'), 'period_credits')
            ->selectSub($this->periodSubquery('COALESCE(SUM(journal_transactions.debit), 0)'), 'period_debits')
            ->with('airline')
            ->orderBy($this->periodSubquery('CASE WHEN COALESCE(SUM(COALESCE(journal_transactions.credit, 0) + COALESCE(journal_transactions.debit, 0)), 0) > 0 THEN 1 ELSE 0 END'), 'desc')
            ->orderByDesc('period_credits')
            ->orderBy('users.id');
    }

    /**
     * Sorts by paid minus charged. Output aliases cannot be used inside an
     * expression in ORDER BY on Postgres, so the sub-select is repeated.
     *
     * @param  Builder<User> $query
     * @return Builder<User>
     */
    public function orderByNet(Builder $query, string $direction): Builder
    {
        return $query->reorder()->orderBy(
            $this->periodSubquery('COALESCE(SUM(journal_transactions.credit), 0) - COALESCE(SUM(journal_transactions.debit), 0)'),
            $direction,
        );
    }

    /**
     * A correlated aggregate over the pilot's journal rows in the period.
     *
     * @return Builder<JournalTransaction>
     */
    private function periodSubquery(string $expression): Builder
    {
        return JournalTransaction::query()
            ->selectRaw($expression)
            ->whereColumn('journal_transactions.journal_id', 'journals.id')
            ->where('journal_transactions.post_date', '>=', $this->start->toDateString())
            ->where('journal_transactions.post_date', '<', CarbonImmutable::instance($this->end)->addDay()->toDateString())
            ->when($this->airlineIds !== [], fn (Builder $query) => $query
                ->where('journal_transactions.ref_model_type', Pirep::class)
                ->whereIn('journal_transactions.ref_model_id', Pirep::query()->select('id')->whereIn('airline_id', $this->airlineIds)));
    }
}
