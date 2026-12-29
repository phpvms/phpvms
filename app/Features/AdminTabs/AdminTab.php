<?php

declare(strict_types=1);

namespace App\Features\AdminTabs;

use App\Features\Hooks\Fill;
use BackedEnum;
use Filafly\Icons\Phosphor\Enums\Phosphor;
use Throwable;

use function Filament\Support\generate_icon_html;

/**
 * One tab on an admin page, added through `FilterAdminPageTabs`.
 *
 * `key` is namespaced ('vendor.name') and is the tab's value in the URL.
 * `label` and `badge` are escaped as text. `content` is a `view` or `html`
 * fill. A tab with `visible: false` is not drawn and its content is not served.
 */
final readonly class AdminTab
{
    public function __construct(
        public string $key,
        public string $label,
        public Fill $content,
        public string|BackedEnum|null $icon = null,
        public string|int|null $badge = null,
        public bool $visible = true,
    ) {}

    public function iconOrDefault(): string|BackedEnum
    {
        $icon = $this->icon ?? Phosphor::ListBulletsLight;

        try {
            // An unknown icon name only throws once the tab bar draws it.
            generate_icon_html($icon);
        } catch (Throwable $throwable) {
            report($throwable);

            return Phosphor::ListBulletsLight;
        }

        return $icon;
    }
}
