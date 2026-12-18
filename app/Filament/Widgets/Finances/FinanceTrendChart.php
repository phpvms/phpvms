<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Finances;

use App\Filament\Concerns\IsDynamicDashboardWidget;
use App\Filament\Concerns\NotesOtherCurrencies;
use App\Filament\Concerns\ReadsPageFilters;
use App\Filament\Pages\Finances;
use App\Queries\FinanceReportQuery;
use Filament\Widgets\Widget;
use MDDev\DynamicDashboard\Contracts\DynamicWidget;
use Override;

/**
 * Revenue and costs per bucket (day, week or month, chosen by the period
 * length) with the net as a line. Plots one currency only (the picked one,
 * else the VA currency), in major units of its own subunit (1 for JPY, 1000
 * for BHD); other currencies are pointed out in the chart's note.
 */
class FinanceTrendChart extends Widget implements DynamicWidget
{
    use IsDynamicDashboardWidget;
    use NotesOtherCurrencies;
    use ReadsPageFilters;

    protected string $view = 'filament.widgets.dashboard.chart';

    protected int|string|array $columnSpan = 'full';

    #[Override]
    public static function canView(): bool
    {
        return Finances::canAccess();
    }

    public static function getWidgetLabel(): string
    {
        return __('filament.finances.trend_heading');
    }

    public static function getDynamicDashboardDefaultWidth(): int
    {
        return 12;
    }

    public static function getDynamicDashboardDefaultHeight(): int
    {
        return 3;
    }

    public static function getDynamicDashboardMinHeight(): int
    {
        return 3;
    }

    #[Override]
    protected function getViewData(): array
    {
        $report = new FinanceReportQuery(
            $this->filterStartDate(),
            $this->filterEndDate(),
            $this->filterAirlines(),
            $this->filterCurrency(),
        );
        $currency = $this->baseCurrency();
        $series = $report->series($currency);

        $toMajor = static fn (int $cents): float => money($cents, $currency)->getValue();

        return [
            'heading'   => static::getWidgetLabel(),
            'chartType' => 'finance',
            'json'      => json_encode([
                'labels'  => $series['labels'],
                'revenue' => array_map($toMajor, $series['credits']),
                'costs'   => array_map($toMajor, $series['debits']),
                'net'     => array_map(
                    static fn (int $credit, int $debit): float => $toMajor($credit - $debit),
                    $series['credits'],
                    $series['debits'],
                ),
                'legend' => [
                    'revenue' => __('common.revenue'),
                    'costs'   => __('common.expenses'),
                    'net'     => __('common.net'),
                ],
                'currency' => $currency,
                'note'     => $this->otherCurrenciesNote($report->totals()),
            ]),
        ];
    }
}
