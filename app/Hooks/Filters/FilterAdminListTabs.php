<?php

declare(strict_types=1);

namespace App\Hooks\Filters;

use App\Features\Hooks\FilterHook;
use Filament\Schemas\Components\Tabs\Tab;

/**
 * Filter over the filter tabs of an admin list page.
 *
 * `$page` is the Filament page class. A listener receives `$hook->value`, the
 * tabs as `[key => Tab]`, and returns the new array; the key is the `?tab=`
 * value. A result that is not an array of `Tab` is dropped and the previous
 * array stays.
 *
 *     public function filter(FilterAdminListTabs $hook): array
 *     {
 *         if ($hook->page !== ListPireps::class) {
 *             return $hook->value;
 *         }
 *
 *         return [...$hook->value, 'acme.manual' => Tab::make('Manual')
 *             ->modifyQueryUsing(fn (Builder $query) => $query->where('source', PirepSource::MANUAL))];
 *     }
 */
final class FilterAdminListTabs extends FilterHook
{
    /**
     * @param class-string          $page
     * @param array<array-key, Tab> $tabs
     */
    public function __construct(
        public readonly string $page,
        array $tabs,
    ) {
        parent::__construct($tabs);
    }

    public static function name(): string
    {
        return 'admin.list.tabs';
    }

    public function accepts(mixed $value): bool
    {
        return is_array($value) && array_all($value, fn (mixed $tab): bool => $tab instanceof Tab);
    }
}
