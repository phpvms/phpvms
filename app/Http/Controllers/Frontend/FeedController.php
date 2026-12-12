<?php

declare(strict_types=1);

namespace App\Http\Controllers\Frontend;

use App\Contracts\Controller;
use App\Enums\PirepState;
use App\Features\Tour\Enums\TourStatus;
use App\Features\Tour\Models\UserTour;
use App\Http\Data\ActivityEventData;
use App\Http\Data\ActivityFeedData;
use App\Models\Flight;
use App\Models\Pirep;
use App\Models\User;
use App\Models\UserAward;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * JSON endpoint for the VA-wide activity feed widget (PvActivityFeed).
 *
 * GET /api/activity
 *
 * Returns an {@see ActivityFeedData}: a live "pilots flying now" count plus the
 * most recent activity across the whole VA (accepted PIREPs, new pilots, new
 * flights, awards), merged newest-first and capped. The widget fetches this once
 * on mount, so the query never blocks the Inertia page's first paint.
 */
final class FeedController extends Controller
{
    /** Rows pulled per source, and the size of the final merged feed. */
    private const int LIMIT = 15;

    public function index(): ActivityFeedData
    {
        return new ActivityFeedData(
            flyingNow: $this->flyingNow(),
            events: $this->events(),
        );
    }

    /**
     * One pilot's activity for their profile: accepted flights, awards, completed
     * tours and the day they joined, newest first, capped.
     *
     * @return list<ActivityEventData>
     */
    public function forUser(User $user, int $limit = 20): array
    {
        $joined = $user->created_at ?? Carbon::now();

        return $this->pireps($user, $limit)
            ->concat($this->awards($user, $limit))
            ->concat($this->tours($user, $limit))
            ->push(['ts' => $joined, 'event' => new ActivityEventData(
                id: 'pilot:'.$user->id,
                type: 'pilot_joined',
                title: 'Joined',
                subtitle: null,
                timestamp: $joined->toIso8601String(),
                icon: 'user-plus',
            )])
            ->sortByDesc(fn (array $e): int => $e['ts']->getTimestamp())
            ->take($limit)
            ->map(fn (array $e): ActivityEventData => $e['event'])
            ->values()
            ->all();
    }

    /** Distinct pilots with a live flight right now (in progress or paused). */
    private function flyingNow(): int
    {
        return Pirep::whereIn('state', [PirepState::IN_PROGRESS, PirepState::PAUSED])
            ->distinct()
            ->count('user_id');
    }

    /**
     * Merge every event source, sort newest-first, cap to LIMIT.
     *
     * @return list<ActivityEventData>
     */
    private function events(): array
    {
        return $this->pireps()
            ->concat($this->pilots())
            ->concat($this->flights())
            ->concat($this->awards())
            ->sortByDesc(fn (array $e): int => $e['ts']->getTimestamp())
            ->take(self::LIMIT)
            ->map(fn (array $e): ActivityEventData => $e['event'])
            ->values()
            ->all();
    }

    /**
     * Recently accepted PIREPs → "{pilot} filed {ident}".
     *
     * @return Collection<int, array{ts: Carbon, event: ActivityEventData}>
     */
    private function pireps(?User $user = null, int $limit = self::LIMIT): Collection
    {
        return Pirep::with(['user', 'airline', 'dpt_airport', 'arr_airport'])
            ->where('state', PirepState::ACCEPTED)
            ->when($user, fn ($query) => $query->where('user_id', $user->id))
            ->orderByDesc('submitted_at')
            ->limit($limit)
            ->get()
            ->map(function (Pirep $p) use ($user): array {
                $ts = Carbon::make($p->submitted_at) ?? $p->created_at ?? Carbon::now();

                return [
                    'ts'    => $ts,
                    'event' => new ActivityEventData(
                        id: 'pirep:'.$p->id,
                        type: 'pirep',
                        title: ($user instanceof User ? 'Filed ' : ($p->user->name ?? 'A pilot').' filed ').$p->ident,
                        subtitle: $this->route($p->dpt_airport?->icao, $p->arr_airport?->icao),
                        timestamp: $ts->toIso8601String(),
                        icon: 'plane-arrival',
                    ),
                ];
            });
    }

    /**
     * Recently registered pilots → "{name} joined".
     *
     * @return Collection<int, array{ts: Carbon, event: ActivityEventData}>
     */
    private function pilots(): Collection
    {
        return User::orderByDesc('created_at')
            ->limit(self::LIMIT)
            ->get()
            ->map(function (User $u): array {
                $ts = $u->created_at ?? Carbon::now();

                return [
                    'ts'    => $ts,
                    'event' => new ActivityEventData(
                        id: 'pilot:'.$u->id,
                        type: 'pilot_joined',
                        title: $u->name.' joined',
                        subtitle: null,
                        timestamp: $ts->toIso8601String(),
                        icon: 'user-plus',
                    ),
                ];
            });
    }

    /**
     * Recently added flights → "New flight {ident}".
     *
     * @return Collection<int, array{ts: Carbon, event: ActivityEventData}>
     */
    private function flights(): Collection
    {
        return Flight::with(['airline', 'dpt_airport', 'arr_airport'])
            ->orderByDesc('created_at')
            ->limit(self::LIMIT)
            ->get()
            ->map(function (Flight $f): array {
                $ts = $f->created_at ?? Carbon::now();

                return [
                    'ts'    => $ts,
                    'event' => new ActivityEventData(
                        id: 'flight:'.$f->id,
                        type: 'flight_added',
                        title: 'New flight '.$f->ident,
                        subtitle: $this->route($f->dpt_airport?->icao, $f->arr_airport?->icao),
                        timestamp: $ts->toIso8601String(),
                        icon: 'route',
                    ),
                ];
            });
    }

    /**
     * Recently earned awards → "{pilot} earned {award}".
     *
     * @return Collection<int, array{ts: Carbon, event: ActivityEventData}>
     */
    private function awards(?User $user = null, int $limit = self::LIMIT): Collection
    {
        return UserAward::with(['user', 'award'])
            ->when($user, fn ($query) => $query->where('user_id', $user->id))
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get()
            ->map(function (UserAward $ua) use ($user): array {
                $ts = $ua->created_at ?? Carbon::now();

                return [
                    'ts'    => $ts,
                    'event' => new ActivityEventData(
                        id: 'award:'.$ua->id,
                        type: 'award',
                        title: ($user instanceof User ? 'Earned ' : ($ua->user->name ?? 'A pilot').' earned ').($ua->award->name ?? 'an award'),
                        subtitle: null,
                        timestamp: $ts->toIso8601String(),
                        icon: 'award',
                    ),
                ];
            });
    }

    /**
     * A pilot's completed tours → "Completed {tour}".
     *
     * @return Collection<int, array{ts: Carbon, event: ActivityEventData}>
     */
    private function tours(User $user, int $limit): Collection
    {
        return UserTour::query()
            ->where('user_id', $user->id)
            ->where('status', TourStatus::Completed)
            ->whereNotNull('completed_at')
            ->orderByDesc('completed_at')
            ->limit($limit)
            ->get()
            ->map(function (UserTour $tour): array {
                $ts = $tour->completed_at ?? Carbon::now();

                return [
                    'ts'    => $ts,
                    'event' => new ActivityEventData(
                        id: 'tour:'.$tour->id,
                        type: 'tour',
                        title: 'Completed '.$tour->name,
                        subtitle: null,
                        timestamp: $ts->toIso8601String(),
                        icon: 'map',
                    ),
                ];
            });
    }

    /** "KJFK → EGLL", or null when neither endpoint is known. */
    private function route(?string $dpt, ?string $arr): ?string
    {
        if ($dpt === null && $arr === null) {
            return null;
        }

        return ($dpt ?? '—').' → '.($arr ?? '—');
    }
}
