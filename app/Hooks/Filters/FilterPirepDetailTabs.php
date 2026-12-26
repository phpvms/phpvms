<?php

declare(strict_types=1);

namespace App\Hooks\Filters;

use App\Features\Hooks\FilterHook;
use App\Features\Pireps\PirepDetailTab;
use App\Models\Pirep;

/**
 * Filter over the addon tabs of the PIREP detail page (Blade themes).
 *
 * A listener receives `$hook->value`, the current list of `PirepDetailTab`, and
 * returns the new list. Core draws its own Summary and Metadata tabs first, then
 * every tab it gets back, in list order. Return the list unchanged to add no
 * tab for this PIREP. A result that is not a list of `PirepDetailTab` is
 * dropped and the previous list stays.
 *
 *     public function filter(FilterPirepDetailTabs $hook): array
 *     {
 *         return [...$hook->value, new PirepDetailTab('acme.notes', 'Notes', Fill::view('acme::notes', ['pirep' => $hook->pirep]))];
 *     }
 */
final class FilterPirepDetailTabs extends FilterHook
{
    /**
     * @param list<PirepDetailTab> $tabs
     */
    public function __construct(
        public readonly Pirep $pirep,
        array $tabs = [],
    ) {
        parent::__construct($tabs);
    }

    public static function name(): string
    {
        return 'pireps.detail.tabs';
    }

    public function accepts(mixed $value): bool
    {
        if (!is_array($value) || !array_is_list($value)) {
            return false;
        }

        return array_all($value, fn (mixed $tab): bool => $tab instanceof PirepDetailTab);
    }
}
