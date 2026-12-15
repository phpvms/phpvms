<?php

use App\Models\User;
use Laravel\Fortify\Fortify;
use PragmaRX\Google2FA\Google2FA;

/**
 * Turn on (and confirm) Fortify two-factor authentication for the user, as if they had set
 * it up from their profile. Returns the TOTP secret, for twoFactorCode().
 *
 * @param list<string> $recoveryCodes
 */
function enableTwoFactor(User $user, array $recoveryCodes = ['recovery-code-one', 'recovery-code-two']): string
{
    $secret = app(Google2FA::class)->generateSecretKey();

    $user->forceFill([
        'two_factor_secret'         => Fortify::currentEncrypter()->encrypt($secret),
        'two_factor_recovery_codes' => Fortify::currentEncrypter()->encrypt(json_encode($recoveryCodes)),
        'two_factor_confirmed_at'   => now(),
    ])->save();

    return $secret;
}

/**
 * The authenticator app's current code for the secret.
 */
function twoFactorCode(string $secret): string
{
    return app(Google2FA::class)->getCurrentOtp($secret);
}

/**
 * Mark the session's password as just confirmed (Laravel's password.confirm middleware).
 *
 * @return array<string, int>
 */
function confirmedPasswordSession(): array
{
    return ['auth.password_confirmed_at' => time()];
}
