<?php

declare(strict_types=1);

namespace App\Features\Profile;

use App\Features\Hooks\Fill;

/**
 * One tab on the pilot's own profile, added through `FilterProfileTabs`.
 *
 * `id` is namespaced ('vendor.name') and unique on the page. `label` is escaped
 * as text. `content` is a `view` or `html` fill.
 */
final readonly class ProfileTab
{
    public function __construct(
        public string $id,
        public string $label,
        public Fill $content,
    ) {}
}
