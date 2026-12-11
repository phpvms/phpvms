<?php

declare(strict_types=1);

namespace App\Features\Pireps;

use App\Features\Hooks\Fill;

/**
 * One tab on the PIREP detail page, added through `FilterPirepDetailTabs`.
 *
 * `id` is namespaced ('vendor.name') and must be unique on the page; it is the
 * tab key. `label` is the tab title, escaped as text. `content` is a `view` or
 * `html` fill and renders like a render hook fill: a view that throws is logged
 * and left out.
 */
final readonly class PirepDetailTab
{
    public function __construct(
        public string $id,
        public string $label,
        public Fill $content,
    ) {}
}
