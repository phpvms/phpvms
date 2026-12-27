<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\Service;
use App\Features\Addons\AddonRegistry;
use App\Support\LegacyModuleLinks;
use Deprecated;

class ModuleService extends Service
{
    #[Deprecated(message: 'Register a Filament navigation item instead.')]
    public function addAdminLink(string $title, string $url, string $icon = ''): void
    {
        app(LegacyModuleLinks::class)->addAdminLink($title, $url, $icon);
    }

    #[Deprecated(message: 'Register a navigation link from the theme or add-on instead.')]
    public function addFrontendLink(string $title, string $url, string $icon = '', bool $logged_in = true): void
    {
        app(LegacyModuleLinks::class)->addFrontendLink($title, $url, $icon, $logged_in);
    }

    /**
     * Update module with the status passed by user.
     */
    #[Deprecated(message: 'Delegate to AddonRegistry::enable()/disable() directly.')]
    public function updateModule(string $name, bool $enabled): void
    {
        if ($enabled) {
            app(AddonRegistry::class)->enable($name);
        } else {
            app(AddonRegistry::class)->disable($name);
        }
    }

    /**
     * Delete Module from the Storage & Database.
     */
    #[Deprecated(message: 'Delegate to AddonRegistry::delete() directly.')]
    public function deleteModule(string $name): void
    {
        app(AddonRegistry::class)->delete($name);
    }
}
