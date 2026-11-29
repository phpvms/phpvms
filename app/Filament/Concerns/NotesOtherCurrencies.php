<?php

declare(strict_types=1);

namespace App\Filament\Concerns;

/**
 * Finance widgets show the base currency only; this points out any money
 * booked in another currency so it is never silently hidden.
 */
trait NotesOtherCurrencies
{
    protected function baseCurrency(): string
    {
        return (string) setting('units.currency');
    }

    /**
     * "+ N other currencies" when the keyed breakdown holds more than the base
     * currency.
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
