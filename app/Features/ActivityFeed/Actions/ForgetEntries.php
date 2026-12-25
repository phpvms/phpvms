<?php

declare(strict_types=1);

namespace App\Features\ActivityFeed\Actions;

use App\Features\ActivityFeed\Models\FeedEntry;
use App\Features\Reactions\Actions\ForgetReactions;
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
            DB::transaction(function () use ($query): void {
                // A query delete fires no model event, so the reactions go here
                app(ForgetReactions::class)->handle('feed_entry', (clone $query)->pluck('id'));
                $query->delete();
            });
        } catch (Throwable $throwable) {
            report($throwable);
        }
    }
}
