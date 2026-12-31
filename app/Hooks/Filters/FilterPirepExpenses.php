<?php

declare(strict_types=1);

namespace App\Hooks\Filters;

use App\Features\Finance\PirepFinanceLine;
use App\Features\Hooks\FilterHook;
use App\Models\Pirep;

/**
 * Filter over the costs of a PIREP, before they're posted to the journals.
 *
 * A listener receives `$hook->value`, the lines, and returns the new list. A
 * result that is not an array of `PirepFinanceLine` is dropped and the previous
 * array stays. The `pilot_pay` line is also what the pilot is credited. It runs
 * again each time the finances are recalculated.
 *
 * Keys: `fuel`, `fare.<code>`, `sale.<name>`, `subfleet`, `expense.<id>`,
 * `airport.<id>`, `event_expense.<name>`, `ground_handling.departure`,
 * `ground_handling.arrival` and `pilot_pay`.
 *
 *     public function filter(FilterPirepExpenses $hook): array
 *     {
 *         return array_filter($hook->value, fn (PirepFinanceLine $line): bool => $line->key !== 'fuel');
 *     }
 */
final class FilterPirepExpenses extends FilterHook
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
        return 'pirep.expenses';
    }

    public function accepts(mixed $value): bool
    {
        return is_array($value) && array_all($value, fn (mixed $line): bool => $line instanceof PirepFinanceLine);
    }
}
