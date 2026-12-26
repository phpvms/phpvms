<?php

declare(strict_types=1);

namespace App\Features\LegacyAdmin;

use App\Models\User;
use Closure;
use Filament\Events\ServingFilament;
use Filament\Facades\Filament;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Symfony\Component\HttpFoundation\Response;

/**
 * Refuses guests and non-admins on every `web` route under /admin, whatever the add-on declared.
 */
final class RequireAdminAccess
{
    // Core's own /admin web routes, each with its own access rule.
    private const array CORE_ROUTES = ['admin.login', 'admin.routeforge.*', 'frontend.pages.preview', 'log-viewer.*'];

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('admin', 'admin/*') && !$request->routeIs(...self::CORE_ROUTES)) {
            $user = $request->user();

            if (!$user instanceof User) {
                throw new AuthenticationException();
            }

            abort_unless(self::allows($request->path(), $user), 403);

            // Livewire updates from a 7.x page (command palette, notifications) must render like the page did.
            if (Livewire::isLivewireRequest()) {
                // $request is Livewire's stand-in here; the panel reads the real one, and reads it while booting.
                app('request')->attributes->set('legacy_admin_page', true);
                ServingFilament::dispatch();
                Filament::setCurrentPanel(Filament::getDefaultPanel());
                Filament::bootCurrentPanel();
            }
        }

        return $next($request);
    }

    /**
     * Below a module panel's path that panel decides, so `access:{module}` is enough there.
     */
    public static function allows(string $path, User $user): bool
    {
        foreach (Filament::getPanels() as $panel) {
            $prefix = trim($panel->getPath(), '/');

            if ($prefix !== '' && $prefix !== 'admin' && Str::is([$prefix, $prefix.'/*'], $path)) {
                return $user->canAccessPanel($panel);
            }
        }

        return $user->hasAdminAccess();
    }
}
