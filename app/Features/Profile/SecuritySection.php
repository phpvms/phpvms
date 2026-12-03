<?php

declare(strict_types=1);

namespace App\Features\Profile;

use App\Models\User;
use App\Settings\AuthenticationSettings;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Collection;
use Laravel\Fortify\Fortify;
use Laravel\Passkeys\Passkey;

/**
 * What the profile's Security section shows: two-factor authentication and passkeys.
 * Both themes render it from `profile.security`; the forms post to Fortify's routes.
 *
 * Changing either factor needs a recently confirmed password (Fortify's `password.confirm`
 * middleware). Until then the section only shows the state and a "Manage" link, which
 * goes through the password confirmation and back (frontend.profile.security).
 */
final readonly class SecuritySection
{
    /**
     * @param Collection<int, Passkey> $passkeys
     * @param list<string>             $recoveryCodes
     */
    public function __construct(
        public bool $twoFactorAvailable,
        public bool $passkeysAvailable,
        public bool $passwordConfirmed,
        public bool $twoFactorEnabled,
        public bool $twoFactorPending,
        public ?string $qrCodeSvg,
        public ?string $setupKey,
        public array $recoveryCodes,
        public Collection $passkeys,
    ) {}

    public static function for(User $user, Session $session): self
    {
        $settings = app(AuthenticationSettings::class);
        $passwordConfirmed = (time() - (int) $session->get('auth.password_confirmed_at', 0)) < (int) config('auth.password_timeout', 10800);
        $twoFactorEnabled = $user->hasEnabledTwoFactorAuthentication();
        $twoFactorPending = !$twoFactorEnabled && $user->two_factor_secret !== null;
        $showSecrets = $passwordConfirmed && $twoFactorPending;

        return new self(
            twoFactorAvailable: $settings->two_factor_enabled,
            passkeysAvailable: $settings->passkeys_enabled,
            passwordConfirmed: $passwordConfirmed,
            twoFactorEnabled: $twoFactorEnabled,
            twoFactorPending: $twoFactorPending,
            qrCodeSvg: $showSecrets ? $user->twoFactorQrCodeSvg() : null,
            setupKey: $showSecrets ? Fortify::currentEncrypter()->decrypt((string) $user->two_factor_secret) : null,
            recoveryCodes: $passwordConfirmed && $twoFactorEnabled ? array_values($user->recoveryCodes()) : [],
            passkeys: $user->passkeys()->latest()->get(),
        );
    }

    /**
     * Hidden when the site offers neither factor and the pilot has nothing left to turn off.
     */
    public function isVisible(): bool
    {
        return $this->twoFactorAvailable
            || $this->passkeysAvailable
            || $this->twoFactorEnabled
            || $this->twoFactorPending
            || $this->passkeys->isNotEmpty();
    }
}
