<?php

declare(strict_types=1);

namespace App\Hooks\Filters;

use App\Features\Dashboard\DashboardWidget;
use App\Features\Hooks\FilterHook;

/**
 * Filter over the addon widgets of the dashboard board (airside theme only).
 *
 * A listener returns `$hook->value` plus its own `DashboardWidget`s. A pilot
 * places them with Customize, like a bundled widget.
 */
final class FilterDashboardWidgets extends FilterHook
{
    /**
     * @param list<DashboardWidget> $widgets
     */
    public function __construct(array $widgets = [])
    {
        parent::__construct($widgets);
    }

    public static function name(): string
    {
        return 'dashboard.widgets';
    }

    public function accepts(mixed $value): bool
    {
        if (!is_array($value) || !array_is_list($value)) {
            return false;
        }

        return array_all($value, fn (mixed $item): bool => $item instanceof DashboardWidget);
    }
}
