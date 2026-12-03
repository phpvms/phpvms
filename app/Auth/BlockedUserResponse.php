<?php

declare(strict_types=1);

namespace App\Auth;

use App\Enums\UserState;
use App\Models\User;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * Keeps pilots who are not ACTIVE or ON_LEAVE from signing in, whatever the factor:
 * password (Fortify login), passkey and social sign-in all ask it before logging in.
 */
final class BlockedUserResponse
{
    public static function canSignIn(User $user): bool
    {
        return $user->state === UserState::ACTIVE || $user->state === UserState::ON_LEAVE;
    }

    /**
     * Stop a page sign-in with the pending, rejected or suspended page. A deleted
     * account fails like wrong credentials.
     *
     * @throws HttpResponseException
     * @throws ValidationException
     */
    public static function abortIfBlocked(User $user): void
    {
        if (self::canSignIn($user)) {
            return;
        }

        Log::info('Trying to login '.$user->ident.', state '.$user->state->getLabel());

        $view = self::viewFor($user);

        if ($view === null) {
            throw ValidationException::withMessages(['email' => [__('auth.failed')]]);
        }

        throw new HttpResponseException(response(view($view)));
    }

    /**
     * Stop a JSON sign-in (passkeys) with a validation error naming the account state.
     *
     * @throws ValidationException
     */
    public static function failIfBlocked(User $user, string $field): void
    {
        if (self::canSignIn($user)) {
            return;
        }

        Log::info('Trying to login '.$user->ident.' with a passkey, state '.$user->state->getLabel());

        throw ValidationException::withMessages([
            $field => [match ($user->state) {
                UserState::PENDING   => __('auth.pending_message'),
                UserState::REJECTED  => __('auth.denied_message'),
                UserState::SUSPENDED => __('auth.suspended_message'),
                default              => __('auth.failed'),
            }],
        ]);
    }

    /**
     * The state page shown to a pilot who can't sign in, or null when there is none (deleted).
     */
    public static function viewFor(User $user): ?string
    {
        return match ($user->state) {
            UserState::PENDING   => 'auth.pending',
            UserState::REJECTED  => 'auth.rejected',
            UserState::SUSPENDED => 'auth.suspended',
            default              => null,
        };
    }
}
