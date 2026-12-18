<?php

declare(strict_types=1);

namespace App\Filament\Concerns;

use App\Queries\FinanceReportQuery;

/**
 * Builds the finance report for the period, airlines and currency the page
 * filters select. Expects the widget to use {@see ReadsPageFilters}.
 */
trait BuildsFinanceReport
{
    /**
     * The period totals of this component instance, keyed by the filters they
     * were built for. Private, so Livewire never persists it: it lives for one
     * request (no static or container state under Octane).
     *
     * @var array{filters: string, totals: array<string, array{credits: int, debits: int, net: int, count: int}>}|null
     */
    private ?array $memoisedTotals = null;

    protected function report(): FinanceReportQuery
    {
        return new FinanceReportQuery(
            $this->filterStartDate(),
            $this->filterEndDate(),
            $this->filterAirlines(),
            $this->filterCurrency(),
        );
    }

    /**
     * {@see FinanceReportQuery::totals()} for the current filters, scanned once
     * a request however many columns ask (`visible()` closures run repeatedly).
     *
     * @return array<string, array{credits: int, debits: int, net: int, count: int}>
     */
    protected function reportTotals(): array
    {
        $report = $this->report();
        $filters = serialize([$report->start->toDateString(), $report->end->toDateString(), $report->airlineIds, $report->currency]);

        if ($this->memoisedTotals === null || $this->memoisedTotals['filters'] !== $filters) {
            $this->memoisedTotals = ['filters' => $filters, 'totals' => $report->totals()];
        }

        return $this->memoisedTotals['totals'];
    }

    /**
     * Whether the period holds money in more than one currency.
     */
    protected function hasMultipleCurrencies(): bool
    {
        return count($this->reportTotals()) > 1;
    }
}
