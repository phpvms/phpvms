<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Finances;

use Override;

class CostsStatWidget extends FinanceStatWidget
{
    public static function getWidgetLabel(): string
    {
        return __('common.expenses');
    }

    public static function getDynamicDashboardDefaultWidth(): int
    {
        return 2;
    }

    #[Override]
    protected function getViewData(): array
    {
        $report = $this->report();
        $totals = $report->totals();
        $current = $this->baseRow($totals)['debits'];
        $previous = $this->baseRow($report->previousPeriod()->totals())['debits'];

        return [
            'label'    => static::getWidgetLabel(),
            'value'    => $this->formatMoney($current),
            'suffix'   => null,
            'note'     => $this->joinNotes($this->deltaNote($current, $previous), $this->otherCurrenciesNote($totals)),
            'icon'     => 'phosphor-hand-coins-light',
            'accent'   => 'amber',
            'noteIcon' => null,
        ];
    }
}
