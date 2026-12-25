<?php

declare(strict_types=1);

namespace App\Providers;

use App\Auth\AuthenticateUser;
use App\Auth\BlockedUserResponse;
use App\Auth\Responses\TwoFactorLoginResponse;
use App\Filament\Auth\LogoutResponse as FilamentLogoutResponse;
use App\Models\User;
use Filament\Auth\Http\Responses\Contracts\LogoutResponse as FilamentLogoutResponseContract;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse as TwoFactorLoginResponseContract;
use Laravel\Fortify\Fortify;
use Laravel\Passkeys\Contracts\PasskeyUser;
use Laravel\Passkeys\Passkeys;
use Override;

/**
 * Wires Laravel Fortify (VMS-143): sign-in with a password, a two-factor code or a
 * passkey, sign-out and password confirmation. Routes and their switches live in
 * config/fortify.php; views resolve through the active theme like every other page.
 *
 * Octane note: everything here sets Fortify's and Passkeys' static callbacks once
 * at worker boot. None of it holds per-request state.
 */
class FortifyServiceProvider extends ServiceProvider
{
    #[Override]
    public function register(): void
    {
        $this->app->singleton(TwoFactorLoginResponseContract::class, TwoFactorLoginResponse::class);

        // Where a sign-in lands when no page was asked for. Fortify's own register() has
        // already copied its default into passkeys.redirect, so both are set here.
        config([
            'fortify.home'      => config('phpvms.login_redirect'),
            'passkeys.redirect' => config('phpvms.login_redirect'),
        ]);

        // The admin panel signs in and out through this login too (it has no login page).
        $this->app->singleton(FilamentLogoutResponseContract::class, FilamentLogoutResponse::class);
    }

    public function boot(): void
    {
        Fortify::authenticateUsing(fn (Request $request): ?User => app(AuthenticateUser::class)($request));

        Fortify::loginView(fn (): View => view('auth.login'));
        Fortify::twoFactorChallengeView(fn (): View => view('auth.two-factor-challenge'));
        Fortify::confirmPasswordView(fn (): View => view('auth.passwords.confirm'));

        // A passkey proves the second factor on its own, so it skips the two-factor
        // challenge, but a pilot who can't sign in with a password can't with a passkey.
        Passkeys::authorizeLoginUsing(function (Request $request, PasskeyUser $user): bool {
            if ($user instanceof User) {
                BlockedUserResponse::failIfBlocked($user, 'credential');
            }

            return true;
        });

        $this->configureRateLimiting();
    }

    private function configureRateLimiting(): void
    {
        RateLimiter::for('login', function (Request $request): array {
            $input = (string) $request->input(Fortify::username());
            $login = Str::transliterate(Str::lower($input));

            // The second limit counts per user, since one pilot ID can be typed many ways.
            $user = app(AuthenticateUser::class)->findUser($input);
            $account = $user ? 'account|'.$user->id : 'unknown|'.$login;

            return [
                Limit::perMinute(5)->by($login.'|'.$request->ip()),
                Limit::perMinute(10)->by($account),
            ];
        });

        RateLimiter::for('two-factor', fn (Request $request): Limit => Limit::perMinute(5)->by((string) $request->session()->get('login.id')));

        RateLimiter::for('passkeys', fn (Request $request): Limit => Limit::perMinute(10)->by((string) ($request->user()?->getAuthIdentifier() ?? $request->ip())));
    }
}
