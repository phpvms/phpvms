<?php

declare(strict_types=1);

namespace App\Features\OAuth\Helpers;

use App\Models\OAuthConnection;
use App\Models\User;
use Illuminate\Contracts\Session\Session;

/**
 * What a social sign-in does once the pilot is logged in: refresh the Discord DM channel
 * and record the OIDC/vaCentral session for back-channel logout.
 *
 * A pilot with two-factor on is logged in by Fortify's challenge instead, after a redirect,
 * so the provider identity waits in the session until then (defer() / finishDeferred()).
 */
final readonly class OAuthLoginFinisher
{
    /**
     * Providers whose sessions are recorded so the provider can end them.
     *
     * @var list<string>
     */
    public const array SESSION_TRACKING_PROVIDERS = ['openidconnect', 'vacentral'];

    private const string DEFERRED_KEY = 'login.oauth';

    public function __construct(
        private OAuthIdentityService $identities,
        private ExternalAuthSessionService $externalSessions,
    ) {}

    /**
     * Call right after the login, once the session id has been regenerated.
     */
    public function finish(User $user, Session $session, OAuthConnection $connection, string $providerUserId, ?string $oidcSid): void
    {
        $this->identities->syncDiscordPrivateChannel($user, $connection->connection_id);

        if (in_array($connection->provider, self::SESSION_TRACKING_PROVIDERS, true)) {
            $this->externalSessions->record($user, $connection, $session->getId(), $providerUserId, $oidcSid);
        }
    }

    /**
     * Keep the provider identity until the two-factor challenge logs the pilot in.
     */
    public function defer(User $user, Session $session, OAuthConnection $connection, string $providerUserId, ?string $oidcSid): void
    {
        $session->put(self::DEFERRED_KEY, [
            'user_id'          => $user->id,
            'connection_id'    => $connection->connection_id,
            'provider_user_id' => $providerUserId,
            'oidc_sid'         => $oidcSid,
        ]);
    }

    /**
     * Finish a sign-in deferred by defer(), if this pilot started one.
     */
    public function finishDeferred(User $user, Session $session): void
    {
        /** @var array{user_id: int, connection_id: string, provider_user_id: string, oidc_sid: string|null}|null $deferred */
        $deferred = $session->pull(self::DEFERRED_KEY);

        if ($deferred === null || $deferred['user_id'] !== $user->id) {
            return;
        }

        $connection = OAuthConnection::query()->where('connection_id', $deferred['connection_id'])->first();

        if ($connection instanceof OAuthConnection) {
            $this->finish($user, $session, $connection, $deferred['provider_user_id'], $deferred['oidc_sid']);
        }
    }
}
