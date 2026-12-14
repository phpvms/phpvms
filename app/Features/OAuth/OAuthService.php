<?php

declare(strict_types=1);

namespace App\Features\OAuth;

use App\Contracts\Service;
use App\Features\OAuth\Helpers\OAuthConnectionService;
use App\Models\UserOAuthToken;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\AbstractProvider;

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

            $updatedToken = $driver->refreshToken($token->refresh_token);

            $token->update([
                'token'         => $updatedToken->token,
                'refresh_token' => $updatedToken->refreshToken,
                'expires_at'    => now()->addSeconds($updatedToken->expiresIn),
            ]);
            Log::debug('OAuth token refresh for user_id '.$token->user_id.' and connection '.$token->connection_id);
        } catch (GuzzleException|InvalidArgumentException|ValidationException $exception) {
            Log::error('Error updating OAuth tokens: '.$exception->getMessage(), ['exception' => $exception, 'token_id' => $token->id]);
        }

        return $token->refresh();
    }

    public function refreshTokenIfExpired(UserOAuthToken $token): UserOAuthToken
    {
        return ($token->is_expired) ? $this->refreshToken($token) : $token;
    }
}
