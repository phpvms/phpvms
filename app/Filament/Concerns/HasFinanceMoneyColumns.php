<?php

declare(strict_types=1);

namespace App\Filament\Concerns;

use Filament\Tables\Columns\TextColumn;

/**
 * Money columns of the finance tables: right-aligned and carrying the
 * `fi-finance-money` hook, which theme.css sets in tabular figures so amounts
 * line up. The category lines modal puts the same hook on its cells.
 */
trait HasFinanceMoneyColumns
{
    protected function moneyColumn(string $name): TextColumn
    {
        return TextColumn::make($name)
            ->alignEnd()
            ->extraAttributes(['class' => 'fi-finance-money']);
    }
}
