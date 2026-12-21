<?php

declare(strict_types=1);

namespace App\Features\ActivityFeed\Listeners;

use App\Features\ActivityFeed\Actions\ForgetEntries;
use App\Models\User;

/**
 * A deleted pilot's entries leave the feed. Bound to the Eloquent `deleted`
 * event, which a soft delete fires; a hard delete is covered by the foreign key cascade.
 */
final readonly class UserDeletedListener
{
    public function __construct(private ForgetEntries $forget) {}

    public function handle(User $user): void
    {
        $this->forget->handle($user);
    }
}
