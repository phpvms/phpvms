<?php

declare(strict_types=1);

namespace App\Support\PirepView;

use App\Support\RegistersViewTabs;

/**
 * Registry of addon-contributed tabs on the ADMIN PIREP view page.
 *
 * `App\Support\PirepView\PirepViewTabRegistry` — the class name and namespace
 * are the addon-facing contract. An addon resolves it from the container in its
 * ServiceProvider::boot() (guarded with `class_exists` so the addon still
 * installs against an older core) and calls `register()`. A DISABLED addon's
 * provider never boots, so its tab is simply never registered — disable-safety
 * is a property of the mechanism, not a runtime `enabled` check. Same idea as
 * App\Support\Extensions\SlotRegistry, but the admin page is not the SPA, so this
 * deliberately lives outside the Extensions hub.
 *
 * Entries carry CLOSURES (label/badge/visible are evaluated per record at
 * render time). The registry is therefore an in-memory, boot-time singleton and
 * must never be cached or serialized.
 *
 * Recognised keys:
 *   id      string   required, namespaced ('vendor.name'). Doubles as the
 *                    Alpine `activeTab` value and the source of the panel's
 *                    DOM id.
 *   label   string|Closure(Pirep): string             required, escaped as text.
 *   badge   string|int|Closure(Pirep): string|int|null  optional, escaped as text.
 *   visible Closure(Pirep): bool                      optional, default true.
 *                    False hides both the button and the panel for that record.
 *   order   int      optional, default 100 — after the built-in tabs. Ties
 *                    break by registration order.
 *   view    string   required. Rendered with ONLY `['record' => $pirep]`.
 */
final class PirepViewTabRegistry
{
    use RegistersViewTabs;

    private const string SUBJECT = 'A PIREP';
}
