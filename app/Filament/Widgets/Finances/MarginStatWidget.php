<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Finances;

use Override;

class MarginStatWidget extends FinanceStatWidget
{
    public static function getWidgetLabel(): string
    {
        return __('filament.finances.margin');
    }

    public static function getDynamicDashboardDefaultWidth(): int
    {
        return 2;
    }

    #[Override]
    protected function getViewData(): array
    {
        $totals = $this->report()->totals();
        $row = $this->baseRow($totals);

        return [
            'label'    => static::getWidgetLabel(),
            'value'    => $row['credits'] > 0 ? round($row['net'] / $row['credits'] * 100).'%' : '—',
            'suffix'   => null,
            'note'     => $this->otherCurrenciesNote($totals),
            'icon'     => 'phosphor-percent-light',
            'accent'   => 'violet',
            'noteIcon' => null,
        ];
    }
}
