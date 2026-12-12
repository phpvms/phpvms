<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Finances;

use App\Filament\Pages\Finances;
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
        $report = $this->report();
        $totals = $report->totals();
        $current = $this->marginPercent($this->baseRow($totals));
        $previous = $this->marginPercent($this->baseRow($report->previousPeriod()->totals()));

        return [
            'label'    => static::getWidgetLabel(),
            'value'    => $current !== null ? $current.'%' : '—',
            'suffix'   => null,
            'note'     => $this->joinNotes($this->deltaPointsNote($current, $previous), $this->otherCurrenciesNote($totals)),
            'icon'     => 'phosphor-percent-light',
            'accent'   => 'violet',
            'noteIcon' => null,
        ];
    }

    /**
     * Net as a share of revenue, or null when there was no revenue.
     *
     * @param array{credits: int, debits: int, net: int, count: int} $row
     */
    private function marginPercent(array $row): ?int
    {
        return $row['credits'] > 0 ? (int) round($row['net'] / $row['credits'] * 100) : null;
    }

    /**
     * Not offered on the Dashboard: a ratio of two cards that are, and the
     * Finances page is the place to read it. An empty list would mean "every
     * dashboard", so the list names the Finances page instead.
     *
     * @return list<class-string>
     */
    #[Override]
    public static function availableForDashboard(): array
    {
        return [Finances::class];
    }
}
