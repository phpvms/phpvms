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
     */
    #[Override]
    protected function getViewData(): array
    {
        $balances = $this->report()->balances();

        return [
            'label'    => static::getWidgetLabel(),
            'value'    => $this->formatMoney($balances[$this->baseCurrency()] ?? 0),
            'suffix'   => null,
            'note'     => $this->joinNotes(__('filament.finances.current_balance'), $this->otherCurrenciesNote($balances)),
            'icon'     => 'phosphor-wallet-light',
            'accent'   => 'rose',
            'noteIcon' => null,
        ];
    }
}
