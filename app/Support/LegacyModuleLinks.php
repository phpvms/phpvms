<?php

declare(strict_types=1);

namespace App\Support;

/**
 * The 7.x $moduleSvc link API, shared with views so 7.x themes still render their menus.
 *
 * @deprecated add menu entries as navigation items; add-on admin pages go in the add-on's own panel
 */
final class LegacyModuleLinks
{
    // Keyed by URL: this object lives as long as an Octane worker, so a repeated add must not stack.
    /** @var array<int, array<string, array{title: string, url: string, icon: string}>> */
    private array $frontendLinks = [0 => [], 1 => []];

    /** @var array<string, array{title: string, url: string, icon: string}> */
    private array $adminLinks = [];

    public function addFrontendLink(string $title, string $url, string $icon = '', bool $logged_in = true): void
    {
        $this->frontendLinks[(int) $logged_in][$url] = ['title' => $title, 'url' => $url, 'icon' => $icon];
    }

    /**
     * @return list<array{title: string, url: string, icon: string}>
     */
    public function getFrontendLinks(mixed $logged_in): array
    {
        return array_values($this->frontendLinks[(int) (bool) $logged_in]);
    }

    public function addAdminLink(string $title, string $url, string $icon = ''): void
    {
        $this->adminLinks[$url] = ['title' => $title, 'url' => $url, 'icon' => $icon];
    }

    /**
     * @return list<array{title: string, url: string, icon: string}>
     */
    public function getAdminLinks(): array
    {
        return array_values($this->adminLinks);
    }
}
