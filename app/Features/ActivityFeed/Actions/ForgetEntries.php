<?php

declare(strict_types=1);

namespace App\Features\ActivityFeed\Actions;

use App\Features\ActivityFeed\Models\FeedEntry;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Delete the feed entries about a subject that is gone or no longer counts.
 * For a user, that is every entry the user made.
 */
final class ForgetEntries
{
    public function handle(Model $subject): void
    {
        $query = $subject instanceof User
            ? FeedEntry::query()->where('user_id', $subject->getKey())
            : FeedEntry::forSubject($subject);

        // Same guard as RecordEntry: the feed never fails the core action.
        try {
            DB::transaction(fn () => $query->delete());
        } catch (Throwable $throwable) {
            report($throwable);
        }
    }
}
