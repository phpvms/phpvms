<?php

declare(strict_types=1);

namespace App\Support\AircraftView;

use App\Support\RegistersViewTabs;
use BackedEnum;
use InvalidArgumentException;

/**
 * Registry of addon-contributed tabs on the ADMIN aircraft edit page. Addons
 * resolve it in boot(), guarded with `class_exists`, and call `register()`.
 * Entries carry closures, so it is a boot-time singleton and never cached.
 *
 * Recognised keys:
 *   id      string   required, namespaced ('vendor.name'). Also the `?relation=` value.
 *   label   string|Closure(Aircraft): string             required, escaped as text.
 *   view    string   required. Rendered with ONLY `['aircraft' => $aircraft]`.
 *   icon    string|BackedEnum                            optional.
 *   badge   string|int|Closure(Aircraft): string|int|null  optional, escaped as text.
 *   visible Closure(Aircraft): bool                      optional, default true.
 *   order   int      optional, default 100. Ties break by registration order.
 */
final class AircraftViewTabRegistry
{
    use RegistersViewTabs {
        register as private registerTab;
    }

    private const string SUBJECT = 'An aircraft';

    /**
     * @param array<string, mixed> $tab
     */
    public function register(array $tab): self
    {
        if (isset($tab['icon']) && !is_string($tab['icon']) && !$tab['icon'] instanceof BackedEnum) {
            throw new InvalidArgumentException('An aircraft view tab "icon" must be a string or a BackedEnum.');
        }

        return $this->registerTab($tab);
    }
}
