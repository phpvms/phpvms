<?php

declare(strict_types=1);

namespace App\Auth;

use App\Exceptions\PilotIdNotFound;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

/**
 * Fortify's credential check (Fortify::authenticateUsing()). The login field takes an
 * email address or a pilot ID such as "VMS0001".
 *
 * Fortify calls it before the two-factor challenge as well as before the login itself,
 * so a pending, rejected or suspended pilot gets their state page without ever being
 * asked for a code.
 */
final readonly class AuthenticateUser
{
    public function __construct(private UserService $userService) {}

    /**
     * @throws HttpResponseException when the credentials are right but the account can't sign in
     */
    public function __invoke(Request $request): ?User
    {
        $user = $this->findUser((string) $request->input('email'));

        if (!$user instanceof User || !Hash::check((string) $request->input('password'), $user->password)) {
            return null;
        }

        BlockedUserResponse::abortIfBlocked($user);

        return $user;
    }

    private function findUser(string $login): ?User
    {
        $login = trim($login);

        if ($login === '') {
            return null;
        }

        if (str_contains($login, '@')) {
            return User::query()->where('email', mb_strtolower($login))->first();
        }

        try {
            return $this->userService->findUserByPilotId($login);
        } catch (PilotIdNotFound) {
            Log::warning('Error logging in, pilot_id not found, id='.$login);

            return null;
        }
    }
}
