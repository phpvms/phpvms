<?php

declare(strict_types=1);

namespace App\Settings;

use Override;
use Spatie\LaravelSettings\Settings;

/**
 * Sign-in factors pilots and admins can use on top of their password.
 *
 * Labels and descriptions: `resources/lang/en/settings.php` under `authentication`.
 */
final class AuthenticationSettings extends Settings
{
    /**
     * Pilots can turn on an authenticator app (TOTP) with recovery codes. When off, nobody can
     * turn it on, but accounts that already use it keep being challenged and can still turn it off.
     */
    public bool $two_factor_enabled = true;

    /**
     * Pilots can add passkeys and sign in with them. Needs HTTPS on the APP_URL domain.
     */
    public bool $passkeys_enabled = false;

    #[Override]
    public static function group(): string
    {
        return 'authentication';
    }
}
