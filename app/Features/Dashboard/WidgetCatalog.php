<?php

declare(strict_types=1);

namespace App\Features\Dashboard;

use App\Features\Hooks\Facades\Hooks;
use App\Features\Hooks\Fill;
use App\Hooks\Filters\FilterDashboardWidgets;

/**
 * The dashboard widgets airside can place: the bundled `route`, `activity`,
 * `news` and `next-flight` widgets, then the addon widgets from `FilterDashboardWidgets`.
 * An id that is not listed here is dropped from a saved layout.
 *
 * A layout is two ordered id lists, one per zone: `grid` and `sidebar`.
 */
final class WidgetCatalog
{
    public const string ZONE_GRID = 'grid';

    public const string ZONE_SIDEBAR = 'sidebar';

    /**
     * A bare widget draws its own surface: outside Customize mode the board gives it
     * no header, border or body padding.
     *
     * @return array<string, array{id: string, title: string, icon: string, zone: string, span: int, default: bool, bare: bool, content?: Fill}>
     */
    public static function all(): array
    {
        $widgets = [
            'route' => [
                'id'      => 'route',
                'title'   => (string) __('dashboard.nav_display'),
                'icon'    => 'globe-alt',
                'zone'    => self::ZONE_GRID,
                'span'    => 2,
                'default' => true,
                'bare'    => false,
            ],
            'activity' => [
                'id'      => 'activity',
                'title'   => (string) __('ui.activity'),
                'icon'    => 'bolt',
                'zone'    => self::ZONE_GRID,
                'span'    => 2,
                'default' => true,
                'bare'    => false,
            ],
            'news' => [
                'id'      => 'news',
                'title'   => (string) __('ui.latest_news'),
                'icon'    => 'newspaper',
                'zone'    => self::ZONE_SIDEBAR,
                'span'    => 1,
                'default' => true,
                'bare'    => false,
            ],
            'next-flight' => [
                'id'      => 'next-flight',
                'title'   => (string) __('ui.next_flight'),
                'icon'    => 'airplane-takeoff',
                'zone'    => self::ZONE_GRID,
                'span'    => 2,
                'default' => false,
                'bare'    => true,
            ],
        ];

        // `??=`: an addon cannot take the id of a bundled widget.
        foreach (Hooks::filter(new FilterDashboardWidgets()) as $widget) {
            $widgets[$widget->id] ??= get_object_vars($widget);
        }

        return $widgets;
    }

    /**
     * @return array{id: string, title: string, icon: string, zone: string, span: int, default: bool, bare: bool, content?: Fill}|null
     */
    public static function find(string $id): ?array
    {
        return self::all()[$id] ?? null;
    }

    /**
     * @return array{grid: list<string>, sidebar: list<string>}
     */
    public static function defaultLayout(): array
    {
        $layout = ['grid' => [], 'sidebar' => []];

        foreach (self::all() as $widget) {
            if ($widget['default']) {
                $layout[$widget['zone']][] = $widget['id'];
            }
        }

        return $layout;
    }

    /**
     * A layout from the browser, cleaned: unknown ids are dropped and an id is
     * placed once. Anything that is not a layout gives the default.
     *
     * @param  array<mixed>|null                                $layout
     * @return array{grid: list<string>, sidebar: list<string>}
     */
    public static function sanitize(?array $layout): array
    {
        if (!is_array($layout['grid'] ?? null) || !is_array($layout['sidebar'] ?? null)) {
            return self::defaultLayout();
        }

        $known = self::all();
        $seen = [];
        $clean = ['grid' => [], 'sidebar' => []];

        foreach (['grid', 'sidebar'] as $zone) {
            foreach ($layout[$zone] as $id) {
                if (is_string($id) && isset($known[$id]) && !isset($seen[$id])) {
                    $seen[$id] = true;
                    $clean[$zone][] = $id;
                }
            }
        }

        return $clean;
    }
}
