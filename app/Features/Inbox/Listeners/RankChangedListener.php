<?php

declare(strict_types=1);

namespace App\Features\Inbox\Listeners;

use App\Events\UserStatsChanged;
use App\Features\Inbox\Notifications\RankChanged;
use App\Models\Rank;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\DB;

final class RankChangedListener
{
    public function handle(UserStatsChanged $event): void
    {
        $pilot = $event->user;

        // Silent for a new pilot's first rank and for the legacy import
        if ($event->stat_name !== 'rank' || $event->old_value === null
            || $pilot->wasRecentlyCreated || Context::hasHidden('phpvms.importing')) {
            return;
        }

        // After commit: a failed insert must not poison the caller's transaction
        DB::afterCommit(fn () => rescue(function () use ($event, $pilot): void {
            // The pilot form passes an id, the rank calculation a model
            $old = $event->old_value instanceof Rank ? $event->old_value : Rank::withTrashed()->find($event->old_value);
            $new = $pilot->rank?->id === (int) $pilot->rank_id ? $pilot->rank : Rank::withTrashed()->find($pilot->rank_id);

            if ($old !== null && $new !== null) {
                $pilot->notify(new RankChanged($old->name, $new->name));
            }
        }));
    }
}
