<?php

declare(strict_types=1);

namespace App\Services\Finance;

use App\Contracts\Service;
use App\Enums\ExpenseType;
use App\Enums\FuelType;
use App\Enums\PirepPhase;
use App\Enums\PirepSource;
use App\Enums\PirepState;
use App\Events\Expenses as ExpensesEvent;
use App\Events\Fares as FaresEvent;
use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\Expense;
use App\Models\Fare;
use App\Models\Pirep;
use App\Models\PirepFare;
use App\Models\Subfleet;
use App\Services\FareService;
use App\Services\FinanceService;
use App\Services\JournalService;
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
            $this->payFuelCosts($pirep);
            $this->payFaresForPirep($pirep);
            $this->payFaresEventsForPirep($pirep);
            $this->payExpensesForSubfleet($pirep);
            $this->payExpensesForPirep($pirep);
            $this->payAirportExpensesForPirep($pirep);
            $this->payExpensesEventsForPirep($pirep);
            $this->payGroundHandlingForPirep($pirep);
            $this->payPilotForPirep($pirep);
        });

        $pirep->airline->journal->refresh();
        $pirep->user->journal->refresh();

        // Recalculate balances...
        $pirep->airline->journal->recalculateBalance();
        $pirep->user->journal->recalculateBalance();

        return $pirep;
    }

    public function deleteFinancesForPirep(Pirep $pirep): void
    {
        $this->journalSvc->deleteAllForObject($pirep);
    }

    /**
     * Collect all of the fares and then post each fare class's profit and
     * the costs for each seat and post it to the journal
     *
     *
     * @throws UnexpectedValueException
     * @throws InvalidArgumentException
     */
    public function payFaresForPirep(Pirep $pirep): void
    {
        $fares = $this->getFaresForPirep($pirep);

        /** @var PirepFare $fare */
        foreach ($fares as $fare) {
            Log::info('Finance: PIREP: '.$pirep->id.', Fare:', $fare->toArray());

            $credit = Money::createFromAmount($fare->count * $fare->price);
            $debit = Money::createFromAmount($fare->count * $fare->cost);

            Log::info('Finance: Calculate: C='.$credit->toAmount().', D='.$debit->toAmount());

            $memo = $fare->type->getLabel().' fare: '.$fare->code.': '.$fare->count
                .'; price: '.$fare->price.', cost: '.$fare->cost;

            $this->journalSvc->post(
                $pirep->airline->journal,
                $credit,
                $debit,
                $pirep,
                $memo,
                $pirep->submitted_at,
                'Fares',
                'fare'
            );
        }
    }

    /**
     * Collect all of the fares from listeners and apply those to the journal
     *
     *
     * @throws UnexpectedValueException
     * @throws InvalidArgumentException
     */
    public function payFaresEventsForPirep(Pirep $pirep): void
    {
        // Throw an event and collect any fares returned from it
        $gathered_fares = event(new FaresEvent($pirep));
        if (!\is_array($gathered_fares)) {
            return;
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

                $this->journalSvc->post(
                    $pirep->airline->journal,
                    $credit,
                    $debit,
                    $pirep,
                    $fare->name,
                    $pirep->submitted_at,
                    $fare->notes,
                    'additional-sales'
                );
            }
        }
    }

    /**
     * Calculate the fuel used by the PIREP and add those costs in
     */
    public function payFuelCosts(Pirep $pirep): void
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

        $this->financeSvc->debitFromJournal(
            $pirep->airline->journal,
            $debit,
            $pirep,
            'Fuel Cost ('.$fuel_cost.'/'.config('phpvms.internal_units.fuel').')',
            'Fuel',
            'fuel',
            $pirep->submitted_at
        );
    }

    /**
     * Calculate what the cost is for the operating an aircraft
     * in this subfleet, as-per the block time
     *
     *
     * @throws UnexpectedValueException
     * @throws InvalidArgumentException
     */
    public function payExpensesForSubfleet(Pirep $pirep): void
    {
        $sf = $pirep->aircraft->subfleet;

        // Haven't entered a cost
        if (!filled($sf->cost_block_hour)) {
            return;
        }

        // Convert to cost per-minute
        $cost_per_min = round($sf->cost_block_hour / 60, 2);

        // Time to use - use the flight time
        $block_time = $pirep->flight_time;

        $debit = Money::createFromAmount($cost_per_min * $block_time);
        Log::info('Finance: Subfleet Block Hourly, D='.$debit->getAmount());

        $this->financeSvc->debitFromJournal(
            $pirep->airline->journal,
            $debit,
            $pirep,
            'Subfleet '.$sf->type.': Block Time Cost',
            'Subfleet '.$sf->type,
            'subfleet',
            $pirep->submitted_at
        );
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
        $expenses = $this->financeSvc->getExpensesForType(
            ExpenseType::FLIGHT,
            $pirep->airline_id
        );

        /*
         * Go through the expenses and apply a mulitplier if present
         */
        $expenses->map(function (Expense $expense, $i) use ($pirep): void {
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

            $debit = Money::createFromAmount($expense->amount);

            // If the expense is marked to charge it to a user (only applicable to Flight)
            // then change the journal to the user's to debit there
            $journal = $pirep->airline->journal;
            if ($expense->charge_to_user) {
                $journal = $pirep->user->journal;
            }

            $this->financeSvc->debitFromJournal(
                $journal,
                $debit,
                $pirep,
                $memo,
                $transaction_group,
                strtolower($klass),
                $pirep->submitted_at
            );
        });
    }

    /**
     * Pay the airport-specific expenses for a PIREP
     */
    public function payAirportExpensesForPirep(Pirep $pirep): void
    {
        $expenses = $this->financeSvc->getExpensesForType(
            ExpenseType::FLIGHT,
            $pirep->airline_id,
            Airport::class,
            $pirep->arr_airport_id
        );

        /*
         * Go through the expenses and apply a mulitplier if present
         */
        $expenses->map(function (Expense $expense, $i) use ($pirep): void {
            Log::info('Finance: PIREP: '.$pirep->id.', airport expense:', $expense->toArray());

            $memo = sprintf('Airport Expense: %s (%s)', $expense->name, $expense->ref_model_id);
            $transaction_group = 'Airport: '.$expense->ref_model_id;

            $debit = Money::createFromAmount($expense->amount);

            // Charge to the airlines journal
            $journal = $pirep->airline->journal;
            $this->financeSvc->debitFromJournal(
                $journal,
                $debit,
                $pirep,
                $memo,
                $transaction_group,
                'airport',
                $pirep->submitted_at
            );
        });
    }

    /**
     * Collect all of the expenses from the listeners and apply those to the journal
     *
     *
     * @throws UnexpectedValueException
     * @throws InvalidArgumentException
     */
    public function payExpensesEventsForPirep(Pirep $pirep): void
    {
        /**
         * Throw an event and collect any expenses returned from it
         */
        $gathered_expenses = event(new ExpensesEvent($pirep));
        if (!\is_array($gathered_expenses)) {
            return;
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

                $debit = Money::createFromAmount($expense->amount);

                // Honour charge_to_user here too — payExpensesForPirep already does, and a
                // listener-supplied Expense had no way to bill the pilot before this.
                $journal = $pirep->airline->journal;
                if ($expense->charge_to_user) {
                    $journal = $pirep->user->journal;
                }

                $this->financeSvc->debitFromJournal(
                    $journal,
                    $debit,
                    $pirep,
                    'Expense: '.$expense->name,
                    $expense->transaction_group ?? 'Expenses',
                    'expense',
                    $pirep->submitted_at
                );
            }
        }
    }

    /**
     * Collect and apply the ground handling cost
     *
     *
     * @throws UnexpectedValueException
     * @throws InvalidArgumentException
     */
    public function payGroundHandlingForPirep(Pirep $pirep): void
    {
        $ground_handling_cost = $this->getGroundHandlingCost($pirep, $pirep->dpt_airport);
        Log::info('Finance: PIREP: '.$pirep->id.'; dpt ground handling: '.$ground_handling_cost);

        $this->financeSvc->debitFromJournal(
            $pirep->airline->journal,
            Money::createFromAmount($ground_handling_cost),
            $pirep,
            'Ground Handling (Departure)',
            'Ground Handling',
            'ground_handling',
            $pirep->submitted_at
        );

        $ground_handling_cost = $this->getGroundHandlingCost($pirep, $pirep->arr_airport);
        Log::info('Finance: PIREP: '.$pirep->id.'; arr ground handling: '.$ground_handling_cost);

        $this->financeSvc->debitFromJournal(
            $pirep->airline->journal,
            Money::createFromAmount($ground_handling_cost),
            $pirep,
            'Ground Handling (Arrival)',
            'Ground Handling',
            'ground_handling',
            $pirep->submitted_at
        );
    }

    /**
     * Figure out what the pilot pay is. Debit it from the airline journal
     * But also reference the PIREP
     *
     *
     * @throws UnexpectedValueException
     * @throws InvalidArgumentException
     */
    public function payPilotForPirep(Pirep $pirep): void
    {
        $pilot_pay = $this->getPilotPay($pirep);

        if ($pirep->flight && !empty($pirep->flight->pilot_pay)) {
            $memo = 'Pilot fixed payment for flight: '.$pirep->flight->pilot_pay;
            Log::info('Finance: PIREP: '.$pirep->id
                .'; pilot pay: fixed for flight='.$pirep->flight->pilot_pay.', total: '.$pilot_pay);
        } else {
            $pilot_pay_rate = $this->getPilotPayRateForPirep($pirep);
            $memo = 'Pilot Payment @ '.$pilot_pay_rate;

            Log::info('Finance: PIREP: '.$pirep->id
                .'; pilot pay: '.$pilot_pay_rate.', total: '.$pilot_pay);
        }

        $this->financeSvc->debitFromJournal(
            $pirep->airline->journal,
            $pilot_pay,
            $pirep,
            $memo,
            'Pilot Pay',
            'pilot_pay',
            $pirep->submitted_at
        );

        $this->financeSvc->creditToJournal(
            $pirep->user->journal,
            $pilot_pay,
            $pirep,
            $memo,
            'Pilot Pay',
            'pilot_pay',
            $pirep->submitted_at
        );
    }

    /**
     * Return all of the fares for the PIREP
     *
     *
     * @return Collection
     */
    public function getFaresForPirep(Pirep $pirep)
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
        // If there is a fixed price for this flight, return that amount
        $flight = $pirep->flight;
        if ($flight && !empty($flight->pilot_pay)) {
            return new Money(Money::convertToSubunit($flight->pilot_pay));
        }

        // Divided by 60 to get the rate per minute
        $pilot_rate = $this->getPilotPayRateForPirep($pirep) / 60;
        $payment = round($pirep->flight_time * $pilot_rate, 2);

        Log::info('Pilot Payment: rate='.$pilot_rate);
        $payment = Money::convertToSubunit($payment);

        return new Money($payment);
    }
}
