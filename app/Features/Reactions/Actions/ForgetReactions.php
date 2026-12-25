<?php

declare(strict_types=1);

namespace App\Features\Reactions\Actions;

use App\Features\Reactions\Models\UserReaction;

/**
 * Deletes the reactions on things that are really gone.
 */
final class ForgetReactions
{
    /**
     * @param iterable<int|string> $ids
     */
    public function handle(string $type, iterable $ids): void
    {
        // The column is a string, which Postgres requires of the bindings too
        $ids = collect($ids)->map(fn (int|string $id): string => (string) $id);

        foreach ($ids->chunk(500) as $chunk) {
            UserReaction::query()->where('reactable_type', $type)->whereIn('reactable_id', $chunk->values()->all())->delete();
        }
    }
}
