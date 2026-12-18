<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Finances;

use Override;

class BalanceStatWidget extends FinanceStatWidget
{
    public static function getWidgetLabel(): string
    {
        return __('filament.finances.balance');
    }

    public static function getDynamicDashboardDefaultWidth(): int
    {
        return 2;
    }

    /**
     * The balance is a running account total, so it ignores the period.
     *
     * The currency picker offers every currency that has transactions, but a
     * VA that changed currency moved its accounts on and left old rows behind.
     * When no account holds the shown currency there is no balance to give:
     * a dash and a note, not a $0.00 that reads as an empty account.
     */
    #[Override]
    protected function getViewData(): array
    {
        $balances = $this->report()->balances();
        $currency = $this->baseCurrency();
        $hasAccount = array_key_exists($currency, $balances);

        return [
            'label'  => static::getWidgetLabel(),
            'value'  => $hasAccount ? $this->formatMoney($balances[$currency]) : '—',
            'suffix' => null,
            'note'   => $hasAccount
                ? $this->joinNotes(__('filament.finances.current_balance'), $this->otherCurrenciesNote($balances))
                : __('filament.finances.no_account_in_currency', ['currency' => $currency]),
            'icon'     => 'phosphor-wallet-light',
            'accent'   => 'rose',
            'noteIcon' => null,
        ];
    }
}
