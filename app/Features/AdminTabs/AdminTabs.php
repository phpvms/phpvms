<?php

declare(strict_types=1);

namespace App\Features\AdminTabs;

use App\Features\Hooks\Facades\Hooks;
use App\Features\Hooks\Fill;
use App\Hooks\Filters\FilterAdminPageTabs;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use Throwable;

class AdminTabs
{
    /**
     * The visible addon tabs of a page, keyed by tab key. The first tab with a key wins.
     *
     * @param  class-string            $page
     * @return array<string, AdminTab>
     */
    public static function for(string $page, ?Model $record = null): array
    {
        /** @var list<AdminTab> $added */
        $added = Hooks::filter(new FilterAdminPageTabs($page, $record));
        $tabs = [];

        foreach ($added as $tab) {
            if ($tab->visible) {
                $tabs[$tab->key] ??= $tab;
            }
        }

        return $tabs;
    }

    /**
     * Never call this while a page view is rendering: a view that throws flushes
     * Blade's global stacks and takes the page with it.
     */
    public static function render(AdminTab $tab): HtmlString
    {
        try {
            return new HtmlString(match ($tab->content->kind) {
                Fill::VIEW => view((string) $tab->content->view, $tab->content->data)->render(),
                default    => (string) $tab->content->html,
            });
        } catch (Throwable $throwable) {
            report($throwable);

            return self::errorPanel();
        }
    }

    public static function errorPanel(): HtmlString
    {
        return new HtmlString('<div class="panel__body panel__body--centred"><p class="text-ink-3 text-sm">'
            .e(__('filament.extension_tab_error'))
            .'</p></div>');
    }
}
