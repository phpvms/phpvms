<?php

declare(strict_types=1);

namespace App\Features\Profile\Actions;

use App\Models\User;
use Laravel\Passport\Token;

/**
 * Revoke one of the pilot's own tokens. Another pilot's token id is ignored.
 */
final class RevokeToken
{
    public function handle(User $user, string $tokenId): void
    {
        $token = $user->tokens()->where('id', $tokenId)->first();

        if ($token !== null) {
            $this->revoke($token);
        }
    }

    public function revoke(Token $token): void
    {
        $token->revoke();
        // The access token and its refresh token are revoked as a pair.
        $token->refreshToken?->revoke();
    }
}
