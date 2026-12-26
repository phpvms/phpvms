<?php

declare(strict_types=1);

namespace App\Support;

use App\Exceptions\AddonNotFoundException;
use App\Features\Addons\AddonRegistry;
use App\Features\Addons\Models\AddonBootCache;
use App\Features\Addons\Support\BootCache;
use App\Models\Addon;

/**
 * Answers the 7.x Nwidart `Module` facade from the add-on registry.
 *
 * @deprecated the Module facade is fully removed in phpvms 8.1; use App\Features\Addons\AddonRegistry, or check_module()
 */
final class LegacyModules
{
    private const string FACADE = 'Nwidart\\Modules\\Facades\\Module';

    private static bool $registered = false;

    // Appended after Composer's loader, so a site that has nwidart keeps the real class.
    public static function register(): void
    {
        if (self::$registered) {
            return;
        }

        self::$registered = true;

        spl_autoload_register(static function (string $class): void {
            if ($class === self::FACADE) {
                class_alias(self::class, $class);
            }
        });
    }

    public static function find(string $name): ?Addon
    {
        return app(AddonRegistry::class)->all()
            ->first(fn (Addon $addon): bool => strcasecmp($addon->getName(), $name) === 0);
    }

    // Boot cache first: 7.x providers call module_path() in register(), before the database is up.
    public static function path(string $name): string
    {
        $cached = app(BootCache::class)->all()
            ->first(fn (AddonBootCache $addon): bool => strcasecmp($addon->name, $name) === 0);

        return $cached->path ?? self::find($name)?->getPath() ?? throw new AddonNotFoundException($name);
    }

    public static function isEnabled(string $name): bool
    {
        return self::find($name)?->isEnabled() ?? false;
    }
}
