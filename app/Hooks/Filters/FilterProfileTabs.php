<?php

declare(strict_types=1);

namespace App\Hooks\Filters;

use App\Features\Hooks\FilterHook;
use App\Features\Profile\ProfileTab;
use App\Http\Data\ProfileData;

/**
 * Filter over the addon tabs on the pilot's own profile (airside theme only).
 *
 * A listener returns `$hook->value` plus its own `ProfileTab`s. They draw after
 * the Profile, Settings and Security tabs, in list order.
 */
final class FilterProfileTabs extends FilterHook
{
    /**
     * @param list<ProfileTab> $tabs
     */
    public function __construct(
        public readonly ProfileData $profile,
        array $tabs = [],
    ) {
        parent::__construct($tabs);
    }

    public static function name(): string
    {
        return 'profile.tabs';
    }

    public function accepts(mixed $value): bool
    {
        if (!is_array($value) || !array_is_list($value)) {
            return false;
        }

        return array_all($value, fn (mixed $item): bool => $item instanceof ProfileTab);
    }
}
