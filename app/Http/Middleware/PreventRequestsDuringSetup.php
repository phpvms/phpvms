<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\PreventRequestsDuringMaintenance;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Keeps the setup and admin panels reachable while setup has the site down.
 */
final class PreventRequestsDuringSetup extends PreventRequestsDuringMaintenance
{
    // The setup and admin panels, which stay up while down, along with Livewire updates from their pages.
    // Panel auth still decides who gets in.
    private const array SETUP_ROUTES = ['system', 'system/*', 'admin', 'admin/*'];

    // Plain web routes under admin/ that are not panel pages; they stay down like the public site.
    public const array NOT_PANEL_ROUTES = ['admin/route-forge/api/*', 'admin/pages/*/preview'];

    // The site's sign-in (Fortify), which is also the panel's: it stays up whenever the panel does.
    public const array SIGN_IN_ROUTES = ['login', 'logout', 'two-factor-challenge', 'passkeys/login', 'passkeys/login/options', 'admin/login'];

    /**
     * @param Request $request
     */
    protected function inExceptArray($request): bool
    {
        if (parent::inExceptArray($request) || $request->is('livewire-*/livewire*.js', ...self::SIGN_IN_ROUTES) || $this->isSetupPath($request->path())) {
            return true;
        }

        return $request->is('livewire-*/update') && $this->onlySetupPages($request);
    }

    /**
     * Livewire batches every pending component into one update, e.g. the toast with the progress poll,
     * so this checks the page each was rendered on, which Livewire's checksum then vouches for.
     */
    private function onlySetupPages(Request $request): bool
    {
        $components = $request->input('components');
        if (!is_array($components) || $components === []) {
            return false;
        }

        foreach ($components as $component) {
            $snapshot = is_array($component) && is_string($component['snapshot'] ?? null)
                ? json_decode($component['snapshot'], true)
                : null;
            $path = is_array($snapshot) ? ($snapshot['memo']['path'] ?? null) : null;

            if (!is_string($path) || !$this->isSetupPath(trim($path, '/'))) {
                return false;
            }
        }

        return true;
    }

    private function isSetupPath(string $path): bool
    {
        return Str::is(self::SETUP_ROUTES, $path) && !Str::is(self::NOT_PANEL_ROUTES, $path);
    }
}
