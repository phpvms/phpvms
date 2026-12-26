<?php

declare(strict_types=1);

namespace App\Features\Dashboard\Livewire;

use App\Features\ActivityFeed\Queries\Feed;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Lazy;
use Livewire\Component;
use Livewire\WithPagination;
use Throwable;

/**
 * The VA-wide activity widget on the dashboard: the latest entries, 15 a page.
 *
 * Loaded lazily, so the dashboard does not wait on the feed query.
 *
 * States: loading, error, empty, loaded.
 */
#[Lazy]
class ActivityFeed extends Component
{
    use WithPagination;

    public function placeholder(): View
    {
        return view('livewire.dashboard.activity-feed', ['state' => 'loading', 'events' => null]);
    }

    public function render(Feed $feed): View
    {
        try {
            $viewer = Auth::user();
            $events = $feed->paginate($viewer instanceof User ? $viewer : null);
        } catch (Throwable $throwable) {
            report($throwable);

            return view('livewire.dashboard.activity-feed', ['state' => 'error', 'events' => null]);
        }

        return view('livewire.dashboard.activity-feed', [
            'state'  => $events->isEmpty() ? 'empty' : 'loaded',
            'events' => $events,
        ]);
    }

    /**
     * A compact relative time: "just now", "3h ago".
     */
    public static function timeAgo(string $iso, ?Carbon $now = null): string
    {
        $seconds = max(0, (int) Carbon::parse($iso)->diffInSeconds($now ?? Carbon::now(), true));

        if ($seconds < 60) {
            return __('activity.time_ago.now');
        }

        $minutes = intdiv($seconds, 60);
        if ($minutes < 60) {
            return __('activity.time_ago.minutes', ['count' => $minutes]);
        }

        $hours = intdiv($minutes, 60);
        if ($hours < 24) {
            return __('activity.time_ago.hours', ['count' => $hours]);
        }

        $days = intdiv($hours, 24);
        if ($days < 30) {
            return __('activity.time_ago.days', ['count' => $days]);
        }

        $months = intdiv($days, 30);

        return $months < 12
            ? __('activity.time_ago.months', ['count' => $months])
            : __('activity.time_ago.years', ['count' => intdiv($months, 12)]);
    }
}
