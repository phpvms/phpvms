<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Finances;

use App\Filament\Concerns\NotesOtherCurrencies;
use App\Filament\Pages\Finances;
use App\Filament\Widgets\DashboardStatWidget;
use App\Queries\FinanceReportQuery;
use Override;

/**
 * Base for the stat strip on the Finances page. Every card reads the same
 * period/airline/currency filters and shows one currency only (the picked one,
 * else the VA currency); anything booked in another currency is pointed out in
 * the note rather than added in.
 */
abstract class FinanceStatWidget extends DashboardStatWidget
{
    use NotesOtherCurrencies;

    protected int|string|array $columnSpan = 1;

    #[Override]
    public static function canView(): bool
    {
        return Finances::canAccess();
    }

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
     * Change against the previous period; a dash when there is nothing to
     * compare with.
     */
    protected function deltaNote(int $current, int $previous): string
    {
        if ($previous === 0) {
            return '—';
        }

        $percent = (int) round(abs($current - $previous) / abs($previous) * 100);

        return __($current >= $previous ? 'filament.finances.delta_up' : 'filament.finances.delta_down', [
            'percent' => $percent,
        ]);
    }

    /**
     * Change in a ratio against the previous period, in percentage points; a
     * dash when either period has no ratio to compare.
     */
    protected function deltaPointsNote(?int $current, ?int $previous): string
    {
        if ($current === null || $previous === null) {
            return '—';
        }

        return __($current >= $previous ? 'filament.finances.delta_points_up' : 'filament.finances.delta_points_down', [
            'points' => abs($current - $previous),
        ]);
    }

    /**
     * The base-currency row of a totals breakdown, zeroed when it has none.
     *
     * @param  array<string, array{credits: int, debits: int, net: int, count: int}> $totals
     * @return array{credits: int, debits: int, net: int, count: int}
     */
    protected function baseRow(array $totals): array
    {
        return $totals[$this->baseCurrency()] ?? ['credits' => 0, 'debits' => 0, 'net' => 0, 'count' => 0];
    }

    /**
     * Join the non-empty note parts.
     */
    protected function joinNotes(?string ...$parts): string
    {
        return implode(' · ', array_filter($parts, filled(...)));
    }

    protected function formatMoney(int $cents): string
    {
        return money($cents, $this->baseCurrency())->format();
    }
}
