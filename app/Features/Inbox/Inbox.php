<?php

declare(strict_types=1);

namespace App\Features\Inbox;

use App\Features\Comments\Notifications\CommentReported;
use App\Features\Inbox\Notifications\AwardEarned;
use App\Features\Inbox\Notifications\BidExpired;
use App\Features\Inbox\Notifications\BidFlightDeleted;
use App\Features\Inbox\Notifications\BidRemoved;
use App\Features\Inbox\Notifications\CommentAdded;
use App\Features\Inbox\Notifications\PirepAccepted;
use App\Features\Inbox\Notifications\PirepCommented;
use App\Features\Inbox\Notifications\PirepRejected;
use App\Features\Inbox\Notifications\RankChanged;
use App\Features\Inbox\Notifications\ReactionAdded;
use App\Features\Inbox\Notifications\TourCompleted;
use App\Features\Inbox\Notifications\TourExpired;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Notifications\DatabaseNotification;

/**
 * The `notifications` table is shared (the admin panel's bell and addons write to
 * it too), so every inbox read, update and delete starts here.
 */
final class Inbox
{
    public const array TYPES = [
        CommentAdded::class,
        CommentReported::class,
        PirepAccepted::class,
        PirepRejected::class,
        PirepCommented::class,
        BidRemoved::class,
        ReactionAdded::class,
        AwardEarned::class,
        RankChanged::class,
        TourCompleted::class,
        TourExpired::class,
        BidExpired::class,
        BidFlightDeleted::class,
    ];

    /** @return Builder<DatabaseNotification> */
    public static function query(?User $user = null): Builder
    {
        return DatabaseNotification::query()
            ->whereIn('type', self::TYPES)
            ->when($user, fn (Builder $query) => $query->whereMorphedTo('notifiable', $user));
    }

    public static function unreadCount(User $user): int
    {
        return self::query($user)->whereNull('read_at')->count();
    }

    /** A path without the host, so a stored URL survives a domain change. */
    public static function commentUrl(string $pirepId, int $commentId): string
    {
        return route('frontend.pireps.show', $pirepId, false).'#comment-'.$commentId;
    }
}
