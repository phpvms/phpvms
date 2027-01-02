<?php

declare(strict_types=1);

namespace App\Services\Finance;

use App\Contracts\Service;
use App\Enums\ExpenseType;
use App\Enums\ExpenseUnit;
use App\Enums\FareType;
use App\Enums\FuelType;
use App\Enums\PirepPhase;
use App\Enums\PirepSource;
use App\Enums\PirepState;
use App\Events\Expenses as ExpensesEvent;
use App\Events\Fares as FaresEvent;
use App\Features\Finance\PirepFinanceLine;
use App\Features\Hooks\Facades\Hooks;
use App\Hooks\Filters\FilterPirepExpenses;
use App\Hooks\Filters\FilterPirepIncome;
use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\Expense;
use App\Models\Fare;
use App\Models\Journal;
use App\Models\Pirep;
use App\Models\PirepArchive;
use App\Models\PirepFare;
use App\Models\Subfleet;
use App\Services\FareService;
use App\Services\FinanceService;
use App\Services\JournalService;
use App\Services\PirepArchiveService;
use App\Support\Math;
use App\Support\Money;
use Exception;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use UnexpectedValueException;

class PirepFinanceService extends Service
{
    /**
     * FinanceService constructor.
     */
    public function __construct(
        private readonly FareService $fareSvc,
        private readonly FinanceService $financeSvc,
        private readonly JournalService $journalSvc
    ) {}

    /**
     * Process all of the finances for a pilot report. This is called
     * from a listener (FinanceEvents)
     *
     *
     * @throws UnexpectedValueException
     * @throws InvalidArgumentException
     * @throws Exception
     */
    public function processFinancesForPirep(Pirep $pirep): Pirep
    {
        if (!$pirep->airline->journal) {
            $pirep->airline->journal = $pirep->airline->initJournal(setting('units.currency', 'USD'));
        }

        if (!$pirep->user->journal) {
            $pirep->user->journal = $pirep->user->initJournal(setting('units.currency', 'USD'));
        }

        // Wrap delete + re-pay in a single transaction so that a partial
        // failure can't leave a journal half-cleared with new entries
        // posted on top. recalculateBalance still runs after the rollback
        // boundary so the cached balance reflects the final committed set.
        DB::transaction(function () use ($pirep): void {
            // The lock keeps a reject or delete from running while the money is
            // posted, and stops the pay landing on a PIREP that is already gone
            $state = Pirep::whereKey($pirep->id)->lockForUpdate()->value('state');
            if (in_array($state, [null, PirepState::REJECTED, PirepState::CANCELLED], true)) {
                Log::info('Finance: PIREP '.$pirep->id.' is rejected, cancelled or gone, nothing posted');

                return;
            }

            // Clean out the expenses first
            $this->deleteFinancesForPirep($pirep);

            Log::info('Finance: Starting PIREP pay for '.$pirep->id);

            // Now start and pay from scratch
            $prices = $this->keepPrices($pirep);
            $fuel = $this->getFuelCostLine($pirep, $prices);
            [$fareCosts, $fareIncome] = $this->getFareLines($pirep);
            [$saleCosts, $saleIncome] = $this->getFareEventLines($pirep);

            $costs = [
                $fuel,
                ...$fareCosts,
                ...$saleCosts,
                ...$this->getSubfleetLines($pirep, $prices),
                ...$this->getStoredExpenseLines($pirep, $prices['expenses'], $prices['mtow'] ?? null),
                ...$this->getStoredExpenseLines($pirep, $prices['airport_expenses'], $prices['mtow'] ?? null),
                ...$this->getExpenseEventLines($pirep, $prices),
                ...$this->getGroundHandlingLines($pirep, $prices),
                $this->getPilotPayLine($pirep, $prices),
            ];

            $this->postLines(
                $pirep,
                Hooks::filter(new FilterPirepExpenses($pirep, $costs)),
                Hooks::filter(new FilterPirepIncome($pirep, [...$fareIncome, ...$saleIncome])),
            );
        });

        $pirep->airline->journal->refresh();
        $pirep->user->journal->refresh();

        // Recalculate balances...
        $pirep->airline->journal->recalculateBalance();
        $pirep->user->journal->recalculateBalance();

        return $pirep;
    }

    /**
     * What the calculation needs, at today's prices: plain numbers in the site's currency
     *
     * @return array<string, mixed>
     */
    public function getPrices(Pirep $pirep): array
    {
        $sf = $pirep->aircraft->subfleet;
        $fixed = empty($pirep->flight->pilot_pay) ? null : $pirep->flight->pilot_pay;

        return [
            'fuel'                      => $this->getFuelPrice($pirep),
            'ground_handling_departure' => $this->getGroundHandlingCost($pirep, $pirep->dpt_airport),
            'ground_handling_arrival'   => $this->getGroundHandlingCost($pirep, $pirep->arr_airport),
            'block_hour'                => filled($sf->cost_block_hour) ? $sf->cost_block_hour : null,
            'subfleet_type'             => $sf->type,
            'pilot_fixed'               => $fixed,
            'pilot_rate'                => $fixed === null ? $this->getPilotPayRateForPirep($pirep) : null,
            'mtow'                      => $this->getMtow($pirep),
            'expenses'                  => $this->getExpensePrices($pirep),
            'airport_expenses'          => $this->getAirportExpensePrices($pirep),
        ];
    }

    /**
     * The stored prices belong to these, so an edit to one takes them all
     * again. Call it with the model that was just updated.
     */
    public function retakePrices(Pirep $pirep): void
    {
        if (!$pirep->wasChanged(['airline_id', 'aircraft_id', 'dpt_airport_id', 'arr_airport_id', 'flight_type', 'flight_id'])) {
            return;
        }

        /** @var Pirep $fresh */
        $fresh = $pirep->fresh();

        // Without an aircraft there is nothing to price
        if ($fresh->aircraft === null) {
            return;
        }

        PirepArchive::whereKey($fresh->id)->whereNotNull('finances')->first()
            ?->update(['finances' => $this->getPrices($fresh)]);
    }

    /**
     * The PIREP's stored prices. One without any takes today's now and keeps them.
     *
     * @return array<string, mixed>
     */
    private function keepPrices(Pirep $pirep): array
    {
        $archive = PirepArchive::find($pirep->id) ?? app(PirepArchiveService::class)->save($pirep);

        if (!$archive->finances) {
            $archive->update(['finances' => $this->getPrices($pirep)]);
        }

        return $archive->finances;
    }

    /**
     * For the pay*() methods, which post one part and store nothing
     *
     * @return array<string, mixed>
     */
    private function readPrices(Pirep $pirep): array
    {
        return PirepArchive::find($pirep->id)->finances ?? $this->getPrices($pirep);
    }

    public function deleteFinancesForPirep(Pirep $pirep): void
    {
        $this->journalSvc->deleteAllForObject($pirep);
    }

    /**
     * Post the lines to the journals. A cost and an income with the same key
     * (a fare) share one row, unless the pilot pays the cost.
     *
     * The filters need the full lists, so a direct pay*() call doesn't run them.
     *
     * @param array<array-key, PirepFinanceLine> $costs
     * @param array<array-key, PirepFinanceLine> $income
     */
    private function postLines(Pirep $pirep, array $costs, array $income = []): void
    {
        foreach ($costs as $line) {
            // Income belongs to the airline, so it can't share a row in the pilot's journal
            $match = $line->chargeToUser ? null : array_find_key($income, fn (PirepFinanceLine $other): bool => $other->key === $line->key);
            $credit = null;

            if ($match !== null) {
                $credit = $income[$match]->amount();
                unset($income[$match]);
            }

            $this->postLine($pirep, $line, $line->chargeToUser ? $pirep->user->journal : $pirep->airline->journal, $credit, $line->amount());

            if ($line->key === 'pilot_pay') {
                $this->postLine($pirep, $line, $pirep->user->journal, $line->amount(), null);
            }
        }

        foreach ($income as $line) {
            $this->postLine($pirep, $line, $pirep->airline->journal, $line->amount(), null);
        }
    }

    private function postLine(Pirep $pirep, PirepFinanceLine $line, Journal $journal, ?Money $credit, ?Money $debit): void
    {
        $this->journalSvc->post(
            $journal,
            $credit,
            $debit,
            $pirep,
            $line->memo,
            $pirep->submitted_at,
            $line->group,
            $line->tag
        );
    }

    public function payFaresForPirep(Pirep $pirep): void
    {
        $this->postLines($pirep, ...$this->getFareLines($pirep));
    }

    /**
     * The cost and the price side of each fare class
     *
     * @return array{list<PirepFinanceLine>, list<PirepFinanceLine>}
     *
     * @throws UnexpectedValueException
     * @throws InvalidArgumentException
     */
    private function getFareLines(Pirep $pirep): array
    {
        $costs = [];
        $income = [];
        $fares = $this->getFaresForPirep($pirep);

        /** @var PirepFare $fare */
        foreach ($fares as $fare) {
            Log::info('Finance: PIREP: '.$pirep->id.', Fare:', $fare->toArray());

            $credit = Money::createFromAmount($fare->count * $fare->price);
            $debit = Money::createFromAmount($fare->count * $fare->cost);

            Log::info('Finance: Calculate: C='.$credit->toAmount().', D='.$debit->toAmount());

            $memo = $fare->type->getLabel().' fare: '.$fare->code.': '.$fare->count
                .'; price: '.$fare->price.', cost: '.$fare->cost;

            $costs[] = new PirepFinanceLine('fare.'.$fare->code, $debit, $memo, 'Fares', 'fare');
            $income[] = new PirepFinanceLine('fare.'.$fare->code, $credit, $memo, 'Fares', 'fare');
        }

        return [$costs, $income];
    }

    public function payFaresEventsForPirep(Pirep $pirep): void
    {
        $this->postLines($pirep, ...$this->getFareEventLines($pirep));
    }

    /**
     * Collect all of the fares from listeners
     *
     * @return array{list<PirepFinanceLine>, list<PirepFinanceLine>}
     *
     * @throws UnexpectedValueException
     * @throws InvalidArgumentException
     */
    private function getFareEventLines(Pirep $pirep): array
    {
        $costs = [];
        $income = [];

        // Throw an event and collect any fares returned from it
        $gathered_fares = event(new FaresEvent($pirep));
        if (!\is_array($gathered_fares)) {
            return [$costs, $income];
        }

        foreach ($gathered_fares as $event_fare) {
            if (!\is_array($event_fare)) {
                continue;
            }

            foreach ($event_fare as $fare) {
                // Make sure it's of type Fare Model
                if (!($fare instanceof Fare)) {
                    Log::info('Finance: Event Fare is not an instance of Fare Model, aborting process!');

                    continue;
                }

                $credit = Money::createFromAmount($fare->price);
                $debit = Money::createFromAmount($fare->cost);
                Log::info('Finance: Income From Listener N='.$fare->name.', C='.$credit.', D='.$debit);

                $costs[] = new PirepFinanceLine('sale.'.$fare->name, $debit, (string) $fare->name, $fare->notes, 'additional-sales');
                $income[] = new PirepFinanceLine('sale.'.$fare->name, $credit, (string) $fare->name, $fare->notes, 'additional-sales');
            }
        }

        return [$costs, $income];
    }

    /**
     * Calculate the fuel used by the PIREP and add those costs in
     */
    public function payFuelCosts(Pirep $pirep): void
    {
        $this->postLines($pirep, [$this->getFuelCostLine($pirep, $this->readPrices($pirep))]);
    }

    private function getFuelPrice(Pirep $pirep): mixed
    {
        // Get Airport Fuel Prices or Use Defaults
        $ap = $pirep->dpt_airport;

        // Get Aircraft Fuel Type from Subfleet
        // And set $fuel_cost according to type (Failsafe is Jet A)
        $sf = $pirep->aircraft->subfleet;
        /** @var FuelType $fuel_type */
        $fuel_type = $sf ? $sf->fuel_type : FuelType::JET_A;

        if ($fuel_type === FuelType::LOW_LEAD) {
            $fuel_cost = empty($ap->fuel_100ll_cost) ? setting('airports.default_100ll_fuel_cost') : $ap->fuel_100ll_cost;
        } elseif ($fuel_type === FuelType::MOGAS) {
            $fuel_cost = empty($ap->fuel_mogas_cost) ? setting('airports.default_mogas_fuel_cost') : $ap->fuel_mogas_cost;
        } else { // Default to JetA
            $fuel_cost = empty($ap->fuel_jeta_cost) ? setting('airports.default_jet_a_fuel_cost') : $ap->fuel_jeta_cost;
        }

        return $fuel_cost;
    }

    /**
     * @param array<string, mixed> $prices
     */
    private function getFuelCostLine(Pirep $pirep, array $prices): PirepFinanceLine
    {
        $fuel_cost = $prices['fuel'];

        if (setting('operations.advanced_fuel', false)) {
            // Find the previous accepted pirep on this aircraft, only looking at older ones so that
            // recalculating finances gives the same result. A pirep that was never submitted (e.g.
            // created from the admin) has no submitted_at, so fall back to when it was flown/created
            $reference_time = $pirep->submitted_at ?? $pirep->block_on_time ?? $pirep->created_at ?? now();
            $prev_flight = Pirep::where([
                'aircraft_id' => $pirep->aircraft->id,
                'state'       => PirepState::ACCEPTED,
                'status'      => PirepPhase::ARRIVED,
            ])
                ->where('id', '!=', $pirep->id)
                ->where('submitted_at', '<=', $reference_time)
                ->orderby('submitted_at', 'desc')
                ->first();

            if ($prev_flight) {
                // If there is a pirep use its values to calculate the remaining fuel
                // and calculate the uplifted fuel amount for this pirep
                $fuel_amount = $pirep->block_fuel->internal() - ($prev_flight->block_fuel->internal() - max(0, $prev_flight->fuel_used->internal()));
                // Aircraft has more than enough fuel in its tanks, no uplift necessary
                if ($fuel_amount < 0) {
                    $fuel_amount = 0;
                }
            } else {
                // No pirep found for aircraft, debit full block fuel
                $fuel_amount = $pirep->block_fuel->internal();
            }
        } else {
            // Setting is false, switch back to basic calculation
            // Negative is fuel taken on after blocks off: it counts as none used here
            $fuel_amount = max(0, $pirep->fuel_used->internal());
        }

        $debit = Money::createFromAmount($fuel_amount * $fuel_cost);
        Log::info('Finance: Fuel cost, (fuel='.$fuel_amount.', cost='.$fuel_cost.') D='.$debit->getAmount());

        return new PirepFinanceLine(
            'fuel',
            $debit,
            'Fuel Cost ('.$fuel_cost.'/'.config('phpvms.internal_units.fuel').')',
            'Fuel',
            'fuel'
        );
    }

    public function payExpensesForSubfleet(Pirep $pirep): void
    {
        $this->postLines($pirep, $this->getSubfleetLines($pirep, $this->readPrices($pirep)));
    }

    /**
     * Calculate what the cost is for the operating an aircraft
     * in this subfleet, as-per the block time
     *
     *
     * @param  array<string, mixed>   $prices
     * @return list<PirepFinanceLine>
     *
     * @throws UnexpectedValueException
     * @throws InvalidArgumentException
     */
    private function getSubfleetLines(Pirep $pirep, array $prices): array
    {
        // Haven't entered a cost
        if ($prices['block_hour'] === null) {
            return [];
        }

        // Convert to cost per-minute
        $cost_per_min = round($prices['block_hour'] / 60, 2);

        // Time to use - use the flight time
        $block_time = $pirep->flight_time;

        $debit = Money::createFromAmount($cost_per_min * $block_time);
        Log::info('Finance: Subfleet Block Hourly, D='.$debit->getAmount());

        return [new PirepFinanceLine(
            'subfleet',
            $debit,
            'Subfleet '.$prices['subfleet_type'].': Block Time Cost',
            'Subfleet '.$prices['subfleet_type'],
            'subfleet'
        )];
    }

    /**
     * Collect all of the expenses and apply those to the journal
     *
     *
     * @throws UnexpectedValueException
     * @throws InvalidArgumentException
     */
    public function payExpensesForPirep(Pirep $pirep): void
    {
        $prices = $this->readPrices($pirep);

        $this->postLines($pirep, $this->getStoredExpenseLines($pirep, $prices['expenses'], $prices['mtow'] ?? null));
    }

    /**
     * @param  list<array<string, mixed>> $expenses
     * @return list<PirepFinanceLine>
     */
    private function getStoredExpenseLines(Pirep $pirep, array $expenses, ?float $mtow): array
    {
        $lines = array_map(fn (array $expense): ?PirepFinanceLine => $this->getExpenseLine($pirep, $expense, $mtow), $expenses);

        return array_values(array_filter($lines));
    }

    /**
     * The line for one expense, or null when its unit has nothing to charge.
     * The quantity is read now, so a corrected PIREP is charged at the stored rate.
     *
     * @param array<string, mixed> $expense
     */
    private function getExpenseLine(Pirep $pirep, array $expense, ?float $mtow): ?PirepFinanceLine
    {
        // Prices stored before rates existed have no unit
        $unit = ExpenseUnit::tryFrom($expense['charged_per'] ?? '') ?? ExpenseUnit::FLIGHT;
        $amount = $expense['amount'];
        $memo = $expense['memo'];

        if ($unit !== ExpenseUnit::FLIGHT) {
            [$quantity, $suffix] = match ($unit) {
                ExpenseUnit::TONNE     => [$mtow ?? $this->getMtow($pirep), 't'],
                ExpenseUnit::PASSENGER => [$this->getFaresForPirep($pirep)->where('type', FareType::PASSENGER)->sum('count'), 'pax'],
                ExpenseUnit::MINUTE    => [$pirep->flight_time, 'min'],
            };

            // Whole kilograms, so the sum in the memo is the sum that is charged
            $quantity = round($quantity ?? 0, 3);

            if ($quantity <= 0) {
                Log::info('Finance: PIREP: '.$pirep->id.', nothing to charge per '.$unit->value.' for "'.$memo.'", skipping');

                return null;
            }

            // A multiplied rate can have more than two decimals
            $rate = preg_replace('/(\.\d{2}\d*?)0+$/', '$1', number_format($amount, 4, '.', ''));
            $memo .= sprintf(': %s %s × %s', $quantity, $suffix, $rate);
            $amount *= $quantity;
        }

        return new PirepFinanceLine(
            $expense['key'],
            Money::createFromAmount($amount),
            $memo,
            $expense['group'],
            $expense['tag'],
            $expense['charge_to_user']
        );
    }

    /**
     * The aircraft's maximum takeoff weight in metric tonnes, null when it isn't set
     */
    private function getMtow(Pirep $pirep): ?float
    {
        $kilograms = $pirep->aircraft?->mtow?->toUnit('kg');

        return $kilograms > 0 ? $kilograms / 1000 : null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function getExpensePrices(Pirep $pirep): array
    {
        $expenses = $this->financeSvc->getExpensesForType(
            ExpenseType::FLIGHT,
            $pirep->airline_id
        );

        $lines = [];

        /*
         * Go through the expenses and apply a mulitplier if present
         */
        $expenses->map(function (Expense $expense, int $i) use ($pirep, &$lines): void {
            // Airport expenses are paid out separately
            if ($expense->ref_model instanceof Airport) {
                return;
            }

            Log::info('Finance: PIREP: '.$pirep->id.', expense:', $expense->toArray());

            // Check to see if there is a certain fleet or flight type set on this expense
            // if there is and it doesn't match up the flight type for the PIREP, skip it
            if ($expense->ref_model_type === Expense::class && filled($expense->flight_type) && ($expense->flight_type->isNotEmpty() && !$expense->flight_type->contains($pirep->flight_type))) {
                return;
            }

            // Get the transaction group name from the ref_model name
            // This way it can be more dynamic and don't have to add special
            // tables or specific expense calls to accomodate all of these
            $klass = 'Expense';
            if ($expense->ref_model_type) {
                $ref = explode('\\', (string) $expense->ref_model_type);
                $klass = end($ref);
            }

            // Form the memo, with some specific ones depending on the group
            if ($expense->ref_model_type === Subfleet::class) {
                if ((int) $expense->ref_model_id === $pirep->aircraft->subfleet->id) {
                    $memo = sprintf('Subfleet Expense: %s (%s) dd', $expense->name, $pirep->aircraft->subfleet->name);
                    $transaction_group = sprintf('Subfleet: %s (%s)', $expense->name, $pirep->aircraft->subfleet->name);
                } else { // Skip any subfleets that weren't used for this flight
                    return;
                }
            } elseif ($expense->ref_model_type === Aircraft::class) {
                if ((int) $expense->ref_model_id === $pirep->aircraft->id) {
                    $memo = sprintf('Aircraft Expense: %s (%s)', $expense->name, $pirep->aircraft->name);
                    $transaction_group = sprintf('Aircraft: %s ', $expense->name)
                        .sprintf('(%s-%s)', $pirep->aircraft->name, $pirep->aircraft->registration);
                } else { // Skip any aircraft expenses that weren't used for this flight
                    return;
                }
            } else {
                // Skip any expenses that aren't for the airline this flight was for
                if ($expense->airline_id && $expense->airline_id !== $pirep->airline_id) {
                    return;
                }

                $memo = 'Expense: '.$expense->name;
                $transaction_group = 'Expense: '.$expense->name;
            }

            if (filled($pirep->aircraft->subfleet->ground_handling_multiplier) && $expense->multiplier == 1) {
                // force into percent mode
                $multiplier = $pirep->aircraft->subfleet->ground_handling_multiplier.'%';
                // do the math and calculate the amount
                $expense->amount = Math::applyAmountOrPercent($expense->amount, $multiplier);
            }

            $lines[] = [
                'key'         => 'expense.'.$expense->id,
                'amount'      => $expense->amount,
                'charged_per' => ($expense->charged_per ?? ExpenseUnit::FLIGHT)->value,
                'memo'        => $memo,
                'group'       => $transaction_group,
                'tag'         => strtolower($klass),
                // Only applicable to flight expenses
                'charge_to_user' => (bool) $expense->charge_to_user,
            ];
        });

        return $lines;
    }

    public function payAirportExpensesForPirep(Pirep $pirep): void
    {
        $prices = $this->readPrices($pirep);

        $this->postLines($pirep, $this->getStoredExpenseLines($pirep, $prices['airport_expenses'], $prices['mtow'] ?? null));
    }

    /**
     * The airport-specific expenses for a PIREP
     *
     * @return list<array<string, mixed>>
     */
    private function getAirportExpensePrices(Pirep $pirep): array
    {
        $expenses = $this->financeSvc->getExpensesForType(
            ExpenseType::FLIGHT,
            $pirep->airline_id,
            Airport::class,
            $pirep->arr_airport_id
        );

        $lines = [];

        /*
         * Go through the expenses and apply a mulitplier if present
         */
        $expenses->map(function (Expense $expense, int $i) use ($pirep, &$lines): void {
            Log::info('Finance: PIREP: '.$pirep->id.', airport expense:', $expense->toArray());

            $memo = sprintf('Airport Expense: %s (%s)', $expense->name, $expense->ref_model_id);
            $transaction_group = 'Airport: '.$expense->ref_model_id;

            $lines[] = [
                'key'            => 'airport.'.$expense->id,
                'amount'         => $expense->amount,
                'charged_per'    => ($expense->charged_per ?? ExpenseUnit::FLIGHT)->value,
                'memo'           => $memo,
                'group'          => $transaction_group,
                'tag'            => 'airport',
                'charge_to_user' => false,
            ];
        });

        return $lines;
    }

    public function payExpensesEventsForPirep(Pirep $pirep): void
    {
        $this->postLines($pirep, $this->getExpenseEventLines($pirep, $this->readPrices($pirep)));
    }

    /**
     * Collect all of the expenses from the listeners
     *
     * @param  array<string, mixed>   $prices
     * @return list<PirepFinanceLine>
     *
     * @throws UnexpectedValueException
     * @throws InvalidArgumentException
     */
    private function getExpenseEventLines(Pirep $pirep, array $prices): array
    {
        $lines = [];

        /**
         * Throw an event and collect any expenses returned from it
         */
        $gathered_expenses = event(new ExpensesEvent($pirep));
        if (!\is_array($gathered_expenses)) {
            return $lines;
        }

        foreach ($gathered_expenses as $event_expense) {
            if (!\is_array($event_expense)) {
                continue;
            }

            foreach ($event_expense as $expense) {
                // Make sure it's of type expense Model
                if (!($expense instanceof Expense)) {
                    continue;
                }

                Log::info('Finance: Expense from listener, N="'
                    .$expense->name.'", A='.$expense->amount);

                // If an airline_id is filled, then see if it matches
                /* @noinspection NotOptimalIfConditionsInspection */
                if (filled($expense->airline_id) && $expense->airline_id !== $pirep->airline_id) {
                    Log::info("Finance: Expense has an airline ID and it doesn't match, skipping");

                    continue;
                }

                $lines[] = $this->getExpenseLine($pirep, [
                    'key'         => 'event_expense.'.$expense->name,
                    'amount'      => $expense->amount,
                    'charged_per' => $expense->charged_per?->value,
                    'memo'        => 'Expense: '.$expense->name,
                    'group'       => $expense->transaction_group ?? 'Expenses',
                    'tag'         => 'expense',
                    // A listener-supplied Expense can bill the pilot too
                    'charge_to_user' => (bool) $expense->charge_to_user,
                ], $prices['mtow'] ?? null);
            }
        }

        return array_values(array_filter($lines));
    }

    public function payGroundHandlingForPirep(Pirep $pirep): void
    {
        $this->postLines($pirep, $this->getGroundHandlingLines($pirep, $this->readPrices($pirep)));
    }

    /**
     * The ground handling cost at both ends
     *
     * @param  array<string, mixed>   $prices
     * @return list<PirepFinanceLine>
     *
     * @throws UnexpectedValueException
     * @throws InvalidArgumentException
     */
    private function getGroundHandlingLines(Pirep $pirep, array $prices): array
    {
        $departure = $prices['ground_handling_departure'];
        Log::info('Finance: PIREP: '.$pirep->id.'; dpt ground handling: '.$departure);

        $arrival = $prices['ground_handling_arrival'];
        Log::info('Finance: PIREP: '.$pirep->id.'; arr ground handling: '.$arrival);

        return [
            new PirepFinanceLine('ground_handling.departure', Money::createFromAmount($departure), 'Ground Handling (Departure)', 'Ground Handling', 'ground_handling'),
            new PirepFinanceLine('ground_handling.arrival', Money::createFromAmount($arrival), 'Ground Handling (Arrival)', 'Ground Handling', 'ground_handling'),
        ];
    }

    public function payPilotForPirep(Pirep $pirep): void
    {
        $this->postLines($pirep, [$this->getPilotPayLine($pirep, $this->readPrices($pirep))]);
    }

    /**
     * Figure out what the pilot pay is. It's debited from the airline journal
     * and credited to the pilot's
     *
     *
     * @param array<string, mixed> $prices
     *
     * @throws UnexpectedValueException
     * @throws InvalidArgumentException
     */
    private function getPilotPayLine(Pirep $pirep, array $prices): PirepFinanceLine
    {
        $pilot_pay = $this->calculatePilotPay($pirep, $prices['pilot_fixed'], $prices['pilot_rate']);

        if ($prices['pilot_fixed'] !== null) {
            $memo = 'Pilot fixed payment for flight: '.$prices['pilot_fixed'];
            Log::info('Finance: PIREP: '.$pirep->id
                .'; pilot pay: fixed for flight='.$prices['pilot_fixed'].', total: '.$pilot_pay);
        } else {
            $memo = 'Pilot Payment @ '.$prices['pilot_rate'];

            Log::info('Finance: PIREP: '.$pirep->id
                .'; pilot pay: '.$prices['pilot_rate'].', total: '.$pilot_pay);
        }

        return new PirepFinanceLine('pilot_pay', $pilot_pay, $memo, 'Pilot Pay', 'pilot_pay');
    }

    /**
     * Return all of the fares for the PIREP
     */
    public function getFaresForPirep(Pirep $pirep): Collection
    {
        // Collect all of the fares and prices
        return $this->fareSvc->getForPirep($pirep);
    }

    /**
     * Return the costs for the ground handling, with the multiplier
     * being applied from the subfleet
     */
    public function getGroundHandlingCost(Pirep $pirep, Airport $airport): ?float
    {
        if (empty($airport->ground_handling_cost)) {
            $gh_cost = setting('airports.default_ground_handling_cost');
        } else {
            $gh_cost = $airport->ground_handling_cost;
        }

        if (!filled($pirep->aircraft->subfleet->ground_handling_multiplier)) {
            return $gh_cost;
        }

        // force into percent mode
        $multiplier = $pirep->aircraft->subfleet->ground_handling_multiplier.'%';

        return Math::applyAmountOrPercent($gh_cost, $multiplier);
    }

    /**
     * Return the pilot's hourly pay for the given PIREP
     *
     *
     *
     * @throws InvalidArgumentException
     */
    public function getPilotPayRateForPirep(Pirep $pirep): ?float
    {
        // Get the base rate for the rank
        $rank = $pirep->user->rank;
        $subfleet_id = $pirep->aircraft->subfleet_id;

        // find the right subfleet
        $override_rate = $rank->subfleets()
            ->where('subfleet_id', $subfleet_id)
            ->first();

        if ($override_rate) {
            $override_rate = $override_rate->pivot;
        }

        if ($pirep->source === PirepSource::ACARS) {
            Log::debug('Source is ACARS');
            $base_rate = $rank->acars_base_pay_rate;

            if ($override_rate) {
                $override_rate = $override_rate->acars_pay;
            }
        } else {
            Log::debug('Source is Manual');
            $base_rate = $rank->manual_base_pay_rate;

            if ($override_rate) {
                $override_rate = $override_rate->manual_pay;
            }
        }

        Log::debug('pilot pay: base rate='.$base_rate.', override='.$override_rate);

        return Math::applyAmountOrPercent(
            $base_rate,
            $override_rate
        );
    }

    /**
     * Get the user's payment amount for a PIREP
     *
     *
     *
     * @throws UnexpectedValueException
     * @throws InvalidArgumentException
     */
    public function getPilotPay(Pirep $pirep): Money
    {
        $flight = $pirep->flight;
        if ($flight && !empty($flight->pilot_pay)) {
            return $this->calculatePilotPay($pirep, $flight->pilot_pay, null);
        }

        return $this->calculatePilotPay($pirep, null, $this->getPilotPayRateForPirep($pirep));
    }

    private function calculatePilotPay(Pirep $pirep, ?float $fixed, ?float $hourly_rate): Money
    {
        // If there is a fixed price for this flight, return that amount
        if ($fixed !== null) {
            return new Money(Money::convertToSubunit($fixed));
        }

        // Divided by 60 to get the rate per minute
        $pilot_rate = $hourly_rate / 60;
        $payment = round($pirep->flight_time * $pilot_rate, 2);

        Log::info('Pilot Payment: rate='.$pilot_rate);
        $payment = Money::convertToSubunit($payment);

        return new Money($payment);
    }
}
