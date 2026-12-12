<?php

declare(strict_types=1);

namespace App\Filament\Concerns;

/**
 * Finance widgets show one currency only; this points out any money booked in
 * another currency so it is never silently hidden. Expects the widget to use
 * {@see ReadsPageFilters}.
 */
trait NotesOtherCurrencies
{
    /**
     * The currency the widget shows: the one the page picked (Finances), else
     * the VA currency (Dashboard).
     */
    protected function baseCurrency(): string
    {
        return $this->filterCurrency() ?? (string) setting('units.currency');
    }

    /**
     * "+ N other currencies" when the keyed breakdown holds more than the base
     * currency. A page that picked a currency narrows the breakdown to it, so
     * the note only shows where no currency was picked.
     *
     * @param array<string, mixed> $byCurrency
     */
    protected function otherCurrenciesNote(array $byCurrency): ?string
    {
        $others = count(array_diff_key($byCurrency, [$this->baseCurrency() => true]));

        return $others > 0
            ? trans_choice('filament.finances.other_currencies', $others, ['count' => $others])
            : null;
    }
}
