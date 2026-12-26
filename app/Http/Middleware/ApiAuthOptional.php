<?php

/**
 * Optional authentication for the API layer.
 */

namespace App\Http\Middleware;

use App\Auth\BlockedUserResponse;
use App\Contracts\Middleware;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Passport\TransientToken;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * The public twin of {@see ApiAuth}: attach the API user when valid
 * credentials are present, otherwise let the request continue as a guest.
 *
 * Resolves a user the same two ways: a Passport bearer token on the `api`
 * guard, or the legacy `api_key` in `X-API-Key` / `Authorization`. Only ACTIVE
 * or ON_LEAVE users count. Missing, invalid or inactive credentials leave the
 * request anonymous instead of answering 401, so endpoints that are public by
 * nature (the news list) keep working for guests and show their private rows
 * only to authenticated clients.
 */
class ApiAuthOptional implements Middleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $this->resolveUser($request);

        if ($user instanceof User) {
            Auth::setUser($user);
            $request->merge(['user' => $user]);
            $request->setUserResolver(static fn (): User => $user);

            // Force english locale for API, as the required-auth middleware does.
            app()->setLocale('en');
        }

        return $next($request);
    }

    private function resolveUser(Request $request): ?User
    {
        // Prefer Passport when an actual bearer token is present, but only touch
        // the `api` guard then: a legacy key sent raw in Authorization has no
        // bearer prefix.
        if ($request->bearerToken() !== null) {
            try {
                $user = Auth::guard('api')->user();

                if ($user instanceof User && $this->allowsAccess($user)) {
                    return $user;
                }
            } catch (Throwable) {
                // A malformed bearer token is simply not an authenticated client.
            }
        }

        $apiKey = $request->header('x-api-key') ?? $request->header('Authorization');

        if ($apiKey === null) {
            return null;
        }

        $user = User::where('api_key', $apiKey)->first();

        if (!$user instanceof User || !$this->allowsAccess($user)) {
            return null;
        }

        // Legacy keys behave as full access, matching ApiAuth.
        $user->withAccessToken(new TransientToken());

        return $user;
    }

    private function allowsAccess(User $user): bool
    {
        return BlockedUserResponse::canSignIn($user);
    }
}
