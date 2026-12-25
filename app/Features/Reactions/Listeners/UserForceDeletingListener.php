<?php

declare(strict_types=1);

namespace App\Features\Reactions\Listeners;

use App\Features\ActivityFeed\Models\FeedEntry;
use App\Features\Comments\Models\PirepUserComment;
use App\Features\Reactions\Actions\ForgetReactions;
use App\Models\User;

/**
 * The database cascades a hard-deleted pilot's comments (and the replies to
 * them) and feed entries, so their reactions are found first.
 */
final readonly class UserForceDeletingListener
{
    public function __construct(private ForgetReactions $forget) {}

    public function handle(User $user): void
    {
        $own = PirepUserComment::query()->withTrashed()->where('user_id', $user->id)->pluck('id');
        $replies = PirepUserComment::query()->withTrashed()->whereIn('parent_id', $own)->pluck('id');

        $this->forget->handle('comment', $own->merge($replies));
        $this->forget->handle('feed_entry', FeedEntry::query()->where('user_id', $user->id)->pluck('id'));
    }
}
