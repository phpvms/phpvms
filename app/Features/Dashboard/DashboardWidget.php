<?php

declare(strict_types=1);

namespace App\Features\Dashboard;

use App\Features\Hooks\Fill;

/**
 * One addon widget on the dashboard board, added through `FilterDashboardWidgets`.
 *
 * `id` is namespaced ('vendor.name'): the pilot's saved layout stores it.
 * `zone` is a `WidgetCatalog::ZONE_*`, `span` is 1 or 2 grid columns, `icon` is a
 * Phosphor name. The other fields mean what they do in {@see WidgetCatalog}.
 */
final readonly class DashboardWidget
{
    public function __construct(
        public string $id,
        public string $title,
        public Fill $content,
        public string $icon = 'puzzle-piece',
        public string $zone = WidgetCatalog::ZONE_GRID,
        public int $span = 2,
        public bool $default = false,
        public bool $bare = false,
    ) {}
}
