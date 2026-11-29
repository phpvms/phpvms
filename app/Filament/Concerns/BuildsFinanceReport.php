<?php

declare(strict_types=1);

namespace App\Filament\Concerns;

use App\Queries\FinanceReportQuery;

/**
 * Builds the finance report for the period and airlines the page filters
 * select. Expects the widget to use {@see ReadsPageFilters}.
 */
trait BuildsFinanceReport
{
    protected function report(): FinanceReportQuery
    {
        return new FinanceReportQuery(
            $this->filterStartDate(),
            $this->filterEndDate(),
            $this->filterAirlines(),
        );
    }
}
