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
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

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

        try {
            // Retried: MySQL and MariaDB can deadlock an insert against the delete of the same row
            $reaction = DB::transaction(fn (): UserReaction => UserReaction::query()->createOrFirst($mine), 5);
        } catch (UniqueConstraintViolationException) {
            // Simultaneous clicks: another request added it, then removed it, before we could read it
            return;
        }

        if ($reaction->wasRecentlyCreated) {
            event(new ReactionAdded($reaction));
        }
    }
}
