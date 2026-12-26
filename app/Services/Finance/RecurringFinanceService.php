<?php

declare(strict_types=1);

namespace App\Services\Finance;

use App\Contracts\Service;
use App\Enums\ExpenseType;
use App\Models\Aircraft;
use App\Models\Airline;
use App\Models\Airport;
use App\Models\Expense;
use App\Models\Journal;
use App\Models\JournalTransaction;
use App\Models\Subfleet;
use App\Services\FinanceService;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Log;

/**
 * Process all of the daily expenses and charge them
 */
class RecurringFinanceService extends Service
{
    public function __construct(
        private readonly FinanceService $financeSvc
    ) {}

    /**
     * Determine the journal to charge to, otherwise, it's charged
     * to every airline journal
     *
     *
     * @return Collection<int, Journal>
     */
    protected function findJournals(Expense $expense): Collection
    {
        if ($expense->airline_id) {
            return Journal::where([
                'morphed_type' => Airline::class,
                'morphed_id'   => $expense->airline_id,
            ])
                ->get();
        }

        $airline_ids = Airline::get(['id'])->pluck('id')->all();

        return Journal::where(['morphed_type' => Airline::class])
            ->whereIn('morphed_id', $airline_ids)
            ->get();
    }

    /**
     * Get the name of the transaction group from the expense
     */
    protected function getMemoAndGroup(Expense $expense): array
    {
        if (!$expense->ref_model && $expense->ref_model_type !== Expense::class) {
            return [null, null];
        }

        if ($expense->ref_model instanceof Airport) {
            $memo = sprintf('Airport Expense: %s (%s)', $expense->name, $expense->ref_model_id);
            $transaction_group = 'Airport: '.$expense->ref_model_id;
        } elseif ($expense->ref_model instanceof Subfleet) {
            $memo = 'Subfleet Expense: '.$expense->name;
            $transaction_group = 'Subfleet: '.$expense->name;
        } elseif ($expense->ref_model instanceof Aircraft) {
            $memo = sprintf('Aircraft Expense: %s (%s)', $expense->name, $expense->ref_model->name);
            $transaction_group = sprintf('Aircraft: %s (%s-%s)', $expense->name, $expense->ref_model->name, $expense->ref_model->registration);
        } else {
            $memo = 'Expense: '.$expense->name;
            $transaction_group = 'Expense: '.$expense->name;
        }

        return [$memo, $transaction_group];
    }

    /**
     * Run all of the daily expense/financials
     */
    public function processExpenses(ExpenseType $type = ExpenseType::DAILY): void
    {
        // Eager-load ref_model and the airline relation on its possible morph
        // targets (Subfleet, Aircraft) in one go, so the per-expense lookup
        // at line ~135 doesn't re-query for $ref_model->airline.
        $expenses = Expense::with([
            'ref_model' => function (MorphTo $morphTo): void {
                $morphTo->morphWith([
                    Subfleet::class => ['airline'],
                    Aircraft::class => ['airline'],
                ]);
            },
        ])->where(['type' => $type->value])->get();

        $tag = 'expense_recurring';
        if ($type === ExpenseType::DAILY) {
            $tag = 'expenses_daily';
        } elseif ($type === ExpenseType::MONTHLY) {
            $tag = 'expenses_monthly';
        }

        /**
         * @var Collection<int, Expense> $expenses
         */
        foreach ($expenses as $expense) {
            // Apply the expenses to the appropriate journals
            $journals = $this->findJournals($expense);
            foreach ($journals as $journal) {
                $amount = $expense->amount;

                // Has this expense already been charged? Check
                // against this specific journal, on today
                $w = [
                    'journal_id'     => $journal->id,
                    'ref_model_type' => Expense::class,
                    'ref_model_id'   => $expense->id,
                ];

                $type = class_basename($expense->ref_model_type);

                $found = JournalTransaction::where($w)
                    ->whereDate('post_date', '=', Carbon::now('UTC')->toDateString())
                    ->count('id');

                if ($found > 0) {
                    Log::info('Expense "'.$expense->name.'" already charged for today, skipping');

                    continue;
                }

                [$memo, $ta_group] = $this->getMemoAndGroup($expense);
                if (empty($memo)) {
                    continue;
                }

                if (empty($ta_group)) {
                    continue;
                }

                // Determine if this object actually belongs to this airline or not.
                // ref_model and its airline are already eager-loaded above via morphWith.
                if ($type === 'Subfleet' || $type === 'Aircraft') {
                    /** @var Aircraft|Subfleet|null $ref_model */
                    $ref_model = $expense->ref_model;
                    if ($ref_model?->airline?->id !== $journal->morphed_id) {
                        Log::info(
                            $type.' id '.$expense->ref_model_id.' does not belong to airline id '.$expense->airline_id.', skipping expense "'.$expense->name.'"'
                        );

                        continue;
                    }
                }

                $this->financeSvc->debitFromJournal(
                    $journal,
                    Money::createFromAmount($amount),
                    $expense,
                    $memo,
                    $ta_group,
                    $tag
                );

                Log::info('Expense memo: "'.$memo.'"; group: "'.$ta_group.'" charged!');
            }
        }
    }
}
