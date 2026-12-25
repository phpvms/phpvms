<?php

declare(strict_types=1);

namespace App\Features\Reactions;

use App\Enums\Ability;
use App\Features\ActivityFeed\Models\FeedEntry;
use App\Features\ActivityFeed\Queries\Feed;
use App\Features\Comments\Models\PirepUserComment;
use App\Models\Pirep;
use App\Models\User;
use App\Models\UserAward;
use App\Settings\ActivityFeedSettings;
use Illuminate\Database\Eloquent\Builder;

/**
 * What can be reacted to, and who may see it.
 */
final class Reactables
{
    /** Short names stored in `reactable_type`, so moving a class never breaks a row. */
    public const array TYPES = [
        'pirep'      => Pirep::class,
        'user_award' => UserAward::class,
        'feed_entry' => FeedEntry::class,
        'comment'    => PirepUserComment::class,
    ];

    /**
     * Those of `$ids` that exist and that the viewer may see.
     *
     * @param  array<int|string> $ids
     * @return list<string>
     */
    public static function visibleIds(string $type, array $ids, ?User $viewer): array
    {
        // Ids come from the browser; Postgres rejects a word compared with an integer key
        if ($type !== 'pirep') {
            $ids = array_filter($ids, fn (int|string $id): bool => ctype_digit((string) $id));
        }

        if ($ids === []) {
            return [];
        }

        $query = match ($type) {
            'pirep'      => Pirep::query(),
            'user_award' => UserAward::query(),
            'feed_entry' => app(Feed::class)->visible($viewer),
            'comment'    => self::comments($viewer),
            default      => null,
        };

        if ($query === null) {
            return [];
        }

        return array_values($query->whereKey($ids)->pluck('id')->map(fn (int|string $id): string => (string) $id)->all());
    }

    /**
     * The thread's rules: deleted takes no reactions, hidden is for staff and
     * its author, and guests read only while the setting is on.
     *
     * @return Builder<PirepUserComment>
     */
    private static function comments(?User $viewer): Builder
    {
        $query = PirepUserComment::query()->whereIn('pirep_id', Pirep::query()->select('id'));

        if (!$viewer instanceof User && !app(ActivityFeedSettings::class)->guests_can_read_comments) {
            return $query->whereRaw('1 = 0');
        }

        $isStaff = $viewer?->can(Ability::View->permission(PirepUserComment::SUBJECT))
            || $viewer?->can(Ability::Edit->permission(PirepUserComment::SUBJECT));

        return $query->when(!$isStaff, fn (Builder $query) => $query->where(
            fn (Builder $query) => $query->whereNull('hidden_at')->orWhere('user_id', $viewer?->id)
        ));
    }
}
