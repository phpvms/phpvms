<?php

declare(strict_types=1);

use App\Http\Middleware\EnsureAuthenticationFeatureIsEnabled;
use Laravel\Fortify\Features;

/*
 * Fortify serves sign-in (password, two-factor challenge, passkeys), sign-out and
 * password confirmation. Registration, password reset and email verification stay
 * on the existing controllers (`Auth::routes()` in routes/web.php), so those
 * features are left out of the list below.
 *
 * Admins turn two-factor and passkeys on or off from the "Authentication" settings
 * group; EnsureAuthenticationFeatureIsEnabled applies that switch to Fortify's routes.
 */
return [

    'guard' => 'web',

    'middleware' => ['web', EnsureAuthenticationFeatureIsEnabled::class],

    'auth_middleware' => 'auth',

    'passwords' => 'users',

    // The login form field. It takes an email address or a pilot ID, see App\Actions\Fortify\AuthenticateUser.
    'username' => 'email',

    'email' => 'email',

    'views' => true,

    // Overridden with phpvms.login_redirect in App\Providers\FortifyServiceProvider.
    'home' => '/dashboard',

    'prefix' => '',

    'domain' => null,

    // Pilot IDs are matched as typed; AuthenticateUser lowercases email addresses itself.
    'lowercase_usernames' => false,

    'limiters' => [
        'login'      => 'login',
        'two-factor' => 'two-factor',
        'passkeys'   => 'passkeys',
    ],

    'passkeys' => [
        'relying_party_id'   => env('PASSKEYS_RELYING_PARTY_ID', parse_url((string) env('APP_URL', 'http://localhost'), PHP_URL_HOST)),
        'allowed_origins'    => [rtrim((string) env('APP_URL', 'http://localhost'), '/')],
        'user_handle_secret' => env('PASSKEYS_USER_HANDLE_SECRET', env('APP_KEY')),
        'timeout'            => 60000,
    ],

    'features' => [
        Features::twoFactorAuthentication([
            'confirm'         => true,
            'confirmPassword' => true,
        ]),
        Features::passkeys([
            'confirmPassword' => true,
        ]),
    ],

];
