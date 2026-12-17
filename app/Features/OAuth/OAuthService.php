<?php

declare(strict_types=1);

namespace App\Features\OAuth;

use App\Contracts\Service;
use App\Features\OAuth\Helpers\OAuthConnectionService;
use App\Models\UserOAuthToken;
use GuzzleHttp\Exception\ClientException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\AbstractProvider;
use Laravel\Socialite\Two\Token;
use Throwable;

class OAuthService extends Service
{
    public function __construct(private readonly OAuthConnectionService $connections) {}

    public function refreshTokensBeforeTheyExpire(): void
    {
        // Refresh tokens that expired within the last 2 days or will expire in the next 24 hours.
        // The future limit ensures we always have a valid token by refreshing it before expiration.
        // The past limit prevents excessive retries—if a token expired more than 2 days ago,
        // we've likely already attempted to refresh it three times. Stopping retries avoids
        // an infinite loop every night.

        // Note: we will apply a different policy for IVAO tokens, they'll be refreshed every week
        // even if they expire every 30min.

        $start_date = now()->subHours(49);
        $end_date = now()->addHours(25);

        $ivaoConnections = $this->connections->all()
            ->where('provider', 'ivao')
            ->pluck('connection_id');

        $tokens = UserOAuthToken::where(function (Builder $query) use ($start_date, $end_date, $ivaoConnections) {
            /** @var Builder<UserOAuthToken> $query */
            return $query->whereNotIn('connection_id', $ivaoConnections)
                ->whereBetween('expires_at', [$start_date, $end_date]);
        })
            ->orWhere(function (Builder $query) use ($ivaoConnections) {
                /** @var Builder<UserOAuthToken> $query */
                return $query->whereIn('connection_id', $ivaoConnections)
                    ->whereBetween('expires_at', [now()->subDays(8), now()->subDays(6)]);
            })
            ->get();

        foreach ($tokens as $token) {
            $this->refreshToken($token);
        }
    }

    public function refreshToken(UserOAuthToken $token): UserOAuthToken
    {
        try {
            $connection = $this->connections->resolve($token->connection_id);

            /** @var AbstractProvider $driver */
            $driver = Socialite::driver($this->connections->driverFor($connection));

            /** @var Token|array<string, mixed>|null $updatedToken */
            $updatedToken = $driver->refreshToken($token->refresh_token);

            // The OpenID Connect driver returns the provider's raw answer.
            if (!is_object($updatedToken)) {
                $updatedToken = new Token(
                    (string) ($updatedToken['access_token'] ?? ''),
                    (string) ($updatedToken['refresh_token'] ?? ''),
                    (int) ($updatedToken['expires_in'] ?? 0),
                    [],
                );
            }

            if (blank($updatedToken->token)) {
                throw new InvalidArgumentException('The provider returned no access token.');
            }

            $token->update([
                'token' => $updatedToken->token,
                // Providers may leave it out when the current one stays valid.
                'refresh_token' => $updatedToken->refreshToken ?: $token->refresh_token,
                'expires_at'    => $updatedToken->expiresIn > 0 ? now()->addSeconds($updatedToken->expiresIn) : null,
            ]);
            Log::debug('OAuth token refresh for user_id '.$token->user_id.' and connection '.$token->connection_id);
        } catch (Throwable $throwable) {
            // Whatever went wrong with this token, the others still need refreshing.
            // A provider refusing the refresh token (revoked by the user, or invalidated)
            // is nothing phpVMS can fix, the user links the account again: a warning.
            $level = $throwable instanceof ClientException ? 'warning' : 'error';
            Log::{$level}('Error updating OAuth tokens: '.$throwable->getMessage(), ['exception' => $throwable, 'token_id' => $token->id]);
        }

        // The account may have been unlinked in the meantime; refresh() would throw.
        return $token->fresh() ?? $token;
    }

    public function refreshTokenIfExpired(UserOAuthToken $token): UserOAuthToken
    {
        return ($token->is_expired) ? $this->refreshToken($token) : $token;
    }
}
