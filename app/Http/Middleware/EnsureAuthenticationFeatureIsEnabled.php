<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Settings\AuthenticationSettings;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Applies the "Authentication" settings to Fortify's routes, which Fortify registers
 * for every enabled feature at boot (config/fortify.php).
 *
 * - Two-factor off: nobody can start or confirm a new set-up. Accounts that already
 *   use it keep the challenge, their recovery codes and the switch to turn it off.
 * - Passkeys off: no passkey sign-in, confirmation or new passkey. Existing passkeys
 *   can still be removed.
 */
final readonly class EnsureAuthenticationFeatureIsEnabled
{
    /**
     * Fortify route names that need two-factor turned on.
     *
     * @var list<string>
     */
    private const array TWO_FACTOR_ROUTES = [
        'two-factor.enable',
        'two-factor.confirm',
        'two-factor.qr-code',
        'two-factor.secret-key',
    ];

    /**
     * Fortify route names that need passkeys turned on.
     *
     * @var list<string>
     */
    private const array PASSKEY_ROUTES = [
        'passkey.login-options',
        'passkey.login',
        'passkey.confirm-options',
        'passkey.confirm',
        'passkey.registration-options',
        'passkey.store',
    ];

    public function __construct(private AuthenticationSettings $settings) {}

    public function handle(Request $request, Closure $next): Response
    {
        $route = $request->route()?->getName();

        if (in_array($route, self::TWO_FACTOR_ROUTES, true) && !$this->settings->two_factor_enabled) {
            abort(404);
        }

        if (in_array($route, self::PASSKEY_ROUTES, true) && !$this->settings->passkeys_enabled) {
            abort(404);
        }

        return $next($request);
    }
}
