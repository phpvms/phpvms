<?php

declare(strict_types=1);

namespace App\Hooks\Filters;

use App\Features\AdminTabs\AdminTab;
use App\Features\Hooks\FilterHook;
use Illuminate\Database\Eloquent\Model;

/**
 * Filter over the addon tabs of an admin page with tabs.
 *
 * `$page` is the Filament page class and `$record` its record (null on
 * Finances and on the Subfleets list, `ListSubfleets`). A listener receives
 * `$hook->value`, the current list of `AdminTab`, and returns the new list; core
 * draws its own tabs first. It runs again when a tab's panel loads. A result
 * that is not a list of `AdminTab` is dropped and the previous list stays.
 *
 *     public function filter(FilterAdminPageTabs $hook): array
 *     {
 *         if ($hook->page !== EditAirline::class) {
 *             return $hook->value;
 *         }
 *
 *         return [...$hook->value, new AdminTab('acme.notes', 'Notes', Fill::view('acme::notes', ['airline' => $hook->record]))];
 *     }
 */
final class FilterAdminPageTabs extends FilterHook
{
    /**
     * @param class-string   $page
     * @param list<AdminTab> $tabs
     */
    public function __construct(
        public readonly string $page,
        public readonly ?Model $record,
        array $tabs = [],
    ) {
        parent::__construct($tabs);
    }

    public static function name(): string
    {
        return 'admin.page.tabs';
    }

    public function accepts(mixed $value): bool
    {
        if (!is_array($value) || !array_is_list($value)) {
            return false;
        }

        return array_all($value, fn (mixed $tab): bool => $tab instanceof AdminTab);
    }
}
