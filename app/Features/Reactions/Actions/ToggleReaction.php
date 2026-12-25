<?php

declare(strict_types=1);

namespace App\Features\Reactions\Actions;

use App\Enums\UserState;
use App\Features\Reactions\Events\ReactionAdded;
use App\Features\Reactions\Models\UserReaction;
use App\Features\Reactions\Reactables;
use App\Features\Reactions\Reaction;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Adds a pilot's reaction, or removes it when it is already there. Active
 * pilots only, on things they may see.
 */
final class ToggleReaction
{
    /**
     * @throws AuthorizationException
     */
    public function handle(User $user, string $type, string $id, string $key): void
    {
        throw_unless(
            $user->state === UserState::ACTIVE && Reactables::visibleIds($type, [$id], $user) !== [],
            AuthorizationException::class,
        );

        $mine = ['user_id' => $user->id, 'reactable_type' => $type, 'reactable_id' => $id, 'reaction' => $key];

        // Removing comes first: a pilot who changed airline can still take the old logo back
        if (UserReaction::query()->where($mine)->delete() > 0) {
            return;
        }

        throw_unless(in_array($key, Reaction::keysFor($user), true), AuthorizationException::class);

        $reaction = UserReaction::query()->createOrFirst($mine);

        if ($reaction->wasRecentlyCreated) {
            event(new ReactionAdded($reaction));
        }
    }
}
