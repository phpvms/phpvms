<?php

declare(strict_types=1);

namespace App\Hooks\Filters;

use App\Features\Finance\PirepFinanceLine;
use App\Features\Hooks\FilterHook;
use App\Models\Pirep;

/**
 * Filter over the income of a PIREP, before it's posted to the airline journal.
 *
 * A listener receives `$hook->value`, the lines, and returns the new list. A
 * result that is not an array of `PirepFinanceLine` is dropped and the previous
 * array stays. An income line and a cost line with the same key are posted as
 * one journal row, with the memo, group and tag of the cost line. A cost the
 * pilot pays stays on its own row. It runs again each time the finances are
 * recalculated.
 *
 * Keys: `fare.<code>` and `sale.<name>`.
 *
 *     public function filter(FilterPirepIncome $hook): array
 *     {
 *         return [...$hook->value, new PirepFinanceLine(
 *             'acme.cargo', Money::createFromAmount(100), 'Cargo bonus', 'Cargo', 'additional-sales',
 *         )];
 *     }
 */
final class FilterPirepIncome extends FilterHook
{
    /**
     * @param array<array-key, PirepFinanceLine> $lines
     */
    public function __construct(
        public readonly Pirep $pirep,
        array $lines,
    ) {
        parent::__construct($lines);
    }

    public static function name(): string
    {
        return 'pirep.income';
    }

    public function accepts(mixed $value): bool
    {
        return is_array($value) && array_all($value, fn (mixed $line): bool => $line instanceof PirepFinanceLine);
    }
}
