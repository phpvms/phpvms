<?php

declare(strict_types=1);

namespace App\Features\Profile\Actions;

use App\Features\OAuth\Helpers\OAuthConnectionService;
use App\Features\OAuth\Helpers\SocialiteProviderRegistry;
use App\Http\Data\ProfileConnectionData;
use App\Models\OAuthConnection;
use App\Models\User;

/**
 * The external accounts a pilot has linked, or can link.
 */
final readonly class ListConnections
{
    public function __construct(
        private OAuthConnectionService $oauthConnections,
        private SocialiteProviderRegistry $socialiteProviders,
    ) {}

    /**
     * @return list<ProfileConnectionData>
     */
    public function handle(User $user): array
    {
        $identities = $user->identities->keyBy('connection_id');
        $connections = $this->oauthConnections->all();

        $connectableIds = $connections
            ->filter(fn (OAuthConnection $connection): bool => $connection->enabled
                && $connection->linking_enabled
                && $this->socialiteProviders->isInstalled($connection->provider))
            ->pluck('connection_id');

        return $connections
            ->filter(fn (OAuthConnection $connection): bool => $identities->has($connection->connection_id)
                || $connectableIds->contains($connection->connection_id))
            ->map(fn (OAuthConnection $connection): ProfileConnectionData => new ProfileConnectionData(
                connectionId: $connection->connection_id,
                displayName: $connection->display_name,
                linked: $identities->has($connection->connection_id),
                linkable: $connectableIds->contains($connection->connection_id),
                providerUserId: $identities->get($connection->connection_id)?->provider_user_id,
            ))
            ->values()
            ->all();
    }
}
