<?php

declare(strict_types=1);

namespace App\Features\LegacyAdmin;

use App\Support\LegacyAbility;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The 7.x `ability:roles,permission,...` route middleware.
 *
 * @deprecated use `can:` with the 8.x permission names
 */
final class LegacyAbilityMiddleware
{
    public function handle(Request $request, Closure $next, string $roles, string ...$permissions): Response
    {
        abort_unless(LegacyAbility::check($request->user(), $roles, implode(',', $permissions)), 403);

        return $next($request);
    }
}
