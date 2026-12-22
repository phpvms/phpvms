<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\PirepSource;
use App\Enums\PirepState;
use App\Enums\UserState;
use App\Features\ActivityFeed\Listeners\AwardAwardedListener;
use App\Features\ActivityFeed\Listeners\PirepPrefiledListener;
use App\Features\ActivityFeed\Listeners\PirepStatusChangeListener;
use App\Features\ActivityFeed\Listeners\TourCompletedListener;
use App\Features\ActivityFeed\Listeners\TourStartedListener;
use App\Features\ActivityFeed\Listeners\UserAcceptedListener;
use App\Features\ActivityFeed\Models\FeedEntry;
use App\Features\ActivityFeed\Models\FeedListener;
use App\Features\Tour\Enums\TourStatus;
use App\Features\Tour\Models\UserTour;
use App\Models\Pirep;
use App\Models\User;
use App\Models\UserAward;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Fill the activity feed from history, so it is not empty after the upgrade.
 *
 * Writes what the live listeners would have written in the last 14 days,
 * where the tables still hold it: the phases of ACARS PIREPs that were not
 * rejected or cancelled (prefiled at creation, started at block off, arrived
 * at block on), awards, started
 * and completed tours that were not cancelled or expired, and accepted
 * pilots. Bids are not backfilled. Safe to run
 * again: the feed's unique key skips entries that exist.
 */
#[AsCommand(name: 'phpvms:backfill-activity-feed', description: 'Backfill the activity feed from PIREP phases, awards, started and completed tours, and pilots')]
#[Signature('phpvms:backfill-activity-feed')]
class BackfillActivityFeed extends Command
{
    private const int CHUNK = 500;

    /** How far back the backfill goes. The feed has no expiry setting to follow. */
    private const int DAYS = 14;

    public function handle(): int
    {
        // Manual PIREPs never pass through the live phases, so they write nothing.
        $acars = fn (): Builder => Pirep::query()
            ->where('source', PirepSource::ACARS)
            ->whereNotIn('state', [PirepState::REJECTED, PirepState::CANCELLED]);
        $tours = fn (): Builder => UserTour::query()->whereIn('status', [TourStatus::InProgress, TourStatus::Completed]);

        $added = $this->backfill(PirepPrefiledListener::KEY, $acars(), 'created_at')
            + $this->backfill(PirepStatusChangeListener::STARTED, $acars(), 'block_off_time')
            + $this->backfill(PirepStatusChangeListener::ARRIVED, $acars(), 'block_on_time')
            + $this->backfill(AwardAwardedListener::KEY, UserAward::query(), 'created_at')
            + $this->backfill(TourStartedListener::KEY, $tours(), 'started_at')
            + $this->backfill(TourCompletedListener::KEY, $tours()->where('status', TourStatus::Completed), 'completed_at')
            + $this->backfill(
                UserAcceptedListener::KEY,
                User::query()->whereNotIn('state', [UserState::PENDING, UserState::REJECTED, UserState::DELETED]),
                'created_at',
            );

        $this->components->info(sprintf('Added %d activity feed entries.', $added));

        return self::SUCCESS;
    }

    /**
     * Backfill one listener from the rows whose `$at` time is inside the window.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel> $query
     * @param  string          $at    column holding when it happened, also the entry's time
     * @return int             entries added
     */
    private function backfill(string $listener, Builder $query, string $at): int
    {
        if (!FeedListener::isOn($listener)) {
            return 0;
        }

        $added = 0;
        $isUser = $query->getModel() instanceof User;
        $userColumn = $isUser ? 'id' : 'user_id';

        $query->where($at, '>=', Carbon::now()->subDays(self::DAYS))
            ->select(array_unique(['id', $userColumn, $at]));

        // A row whose pilot is gone would fail the feed's user foreign key.
        if (!$isUser) {
            $query->whereIn('user_id', User::query()->select('id'));
        }

        $query->chunkById(self::CHUNK, function (Collection $models) use ($listener, $at, $userColumn, &$added): void {
            $rows = $models->map(function (Model $model) use ($listener, $at, $userColumn): array {
                $time = Carbon::make($model->getAttribute($at));

                return [
                    'listener'     => $listener,
                    'user_id'      => $model->getAttribute($userColumn),
                    'subject_type' => FeedEntry::typeFor($model),
                    'subject_id'   => (string) $model->getKey(),
                    'created_at'   => $time,
                    'updated_at'   => $time,
                ];
            })->all();

            $added += FeedEntry::query()->insertOrIgnore($rows);
        });

        return $added;
    }
}
