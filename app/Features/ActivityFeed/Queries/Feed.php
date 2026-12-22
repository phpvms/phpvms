<?php

declare(strict_types=1);

namespace App\Features\ActivityFeed\Queries;

use App\Enums\UserState;
use App\Features\ActivityFeed\Listeners\AwardAwardedListener;
use App\Features\ActivityFeed\Listeners\BidPlacedListener;
use App\Features\ActivityFeed\Listeners\PirepPrefiledListener;
use App\Features\ActivityFeed\Listeners\PirepStatusChangeListener;
use App\Features\ActivityFeed\Listeners\TourCompletedListener;
use App\Features\ActivityFeed\Listeners\TourStartedListener;
use App\Features\ActivityFeed\Listeners\UserAcceptedListener;
use App\Features\ActivityFeed\Models\FeedEntry;
use App\Features\Tour\Models\UserTour;
use App\Http\Data\ActivityEventData;
use App\Models\Pirep;
use App\Models\User;
use App\Models\UserAward;
use App\Settings\ActivityFeedSettings;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * Reads the stored activity feed for the dashboard widget, `/api/activity`,
 * profiles and permalinks.
 *
 * Who sees what: entries of pilots who are not ACTIVE or ON_LEAVE are hidden.
 * Guests see nothing unless `public_permalinks` is on, and never bids, which
 * show a pilot's planned flights.
 */
final readonly class Feed
{
    /** Key => [lang key, icon]. A key not listed here is never shown. */
    public const array KEYS = [
        PirepPrefiledListener::KEY         => ['prefiled', 'phosphor.clipboard-text.light'],
        PirepStatusChangeListener::STARTED => ['started', 'phosphor.airplane-takeoff.light'],
        PirepStatusChangeListener::ARRIVED => ['arrived', 'phosphor.airplane-landing.light'],
        BidPlacedListener::KEY             => ['bid', 'phosphor.bookmark-simple.light'],
        AwardAwardedListener::KEY          => ['award', 'phosphor.trophy.light'],
        TourStartedListener::KEY           => ['tour_started', 'phosphor.map-trifold.light'],
        TourCompletedListener::KEY         => ['tour_completed', 'phosphor.flag-checkered.light'],
        UserAcceptedListener::KEY          => ['joined', 'phosphor.user-plus.light'],
    ];

    public function __construct(private ActivityFeedSettings $settings) {}

    /**
     * The newest entries across the VA, one page at a time, for the dashboard
     * widget. An entry whose subject is gone drops out, so a page can show
     * fewer than $perPage.
     *
     * @return Paginator<int, ActivityEventData>
     */
    public function paginate(?User $viewer, int $perPage = 15): Paginator
    {
        $page = $this->visible($viewer)->simplePaginate($perPage);

        return $page->setCollection(collect($this->present($page->items(), withActor: true)));
    }

    /**
     * The newest entries across the VA.
     *
     * @return list<ActivityEventData>
     */
    public function latest(?User $viewer, int $limit = 15): array
    {
        return $this->present($this->visible($viewer)->limit($limit)->get(), withActor: true);
    }

    /**
     * One pilot's entries, for their profile.
     *
     * @return list<ActivityEventData>
     */
    public function forUser(User $user, ?User $viewer, int $limit = 20): array
    {
        return $this->present($this->visible($viewer)->where('user_id', $user->id)->limit($limit)->get(), withActor: false);
    }

    /** One entry for its permalink page, or null when the viewer may not see it. */
    public function find(int $id, ?User $viewer): ?ActivityEventData
    {
        return $this->present($this->visible($viewer)->whereKey($id)->get(), withActor: true)[0] ?? null;
    }

    /** @return Builder<FeedEntry> */
    private function visible(?User $viewer): Builder
    {
        $keys = array_keys(self::KEYS);

        if (!$viewer instanceof User) {
            $keys = $this->settings->public_permalinks ? array_values(array_diff($keys, [BidPlacedListener::KEY])) : [];
        }

        return FeedEntry::query()
            ->whereIn('listener', $keys)
            ->whereHas('user', fn (Builder $q) => $q->whereIn('state', [UserState::ACTIVE, UserState::ON_LEAVE]))
            ->with(['user', 'subject' => fn (MorphTo $morph) => $morph->morphWith([
                Pirep::class     => ['dpt_airport', 'arr_airport', 'airline'],
                UserAward::class => ['award'],
            ])])
            ->latest()
            ->orderByDesc('id');
    }

    /**
     * @param  iterable<FeedEntry>     $entries
     * @return list<ActivityEventData>
     */
    private function present(iterable $entries, bool $withActor): array
    {
        $events = [];

        foreach ($entries as $entry) {
            $event = $this->event($entry, $withActor);
            if ($event instanceof ActivityEventData) {
                $events[] = $event;
            }
        }

        return $events;
    }

    /** Null when the subject is gone and the entry kept no snapshot of it. */
    private function event(FeedEntry $entry, bool $withActor): ?ActivityEventData
    {
        [$lang, $icon] = self::KEYS[$entry->listener];
        $subject = $entry->subject;
        $data = $entry->data ?? [];

        [$name, $route, $url] = match (true) {
            $subject instanceof Pirep     => [$subject->ident, $this->route($subject->dpt_airport?->icao, $subject->arr_airport?->icao), route('frontend.pireps.show', $subject->id)],
            $subject instanceof UserAward => [$subject->award?->name, null, null],
            $subject instanceof UserTour  => [$subject->name, null, $subject->bundle_id ? route('frontend.tours.show', $subject->bundle_id) : null],
            $subject instanceof User      => ['', null, null],
            // A flown bid is deleted; its entry carries what it showed.
            $entry->listener === BidPlacedListener::KEY => [
                $data['flight'] ?? null,
                $this->route($data['dpt'] ?? null, $data['arr'] ?? null),
                isset($data['flight_id']) ? route('frontend.flights.show', $data['flight_id']) : null,
            ],
            default => [null, null, null],
        };

        if ($name === null) {
            return null;
        }

        $at = $entry->created_at ?? Carbon::now();
        $action = __('activity.'.$lang);

        return new ActivityEventData(
            id: (string) $entry->id,
            type: $entry->listener,
            title: trim(ucfirst($action).' '.$name),
            action: $action,
            target: $name,
            targetUrl: $url,
            subtitle: $route,
            timestamp: $at->toIso8601String(),
            icon: $icon,
            url: route('frontend.feed.show', $entry->id),
            actor: $withActor ? $entry->user?->name_private : null,
            actorUrl: $withActor && $entry->user ? route('frontend.profile.show.public', $entry->user->id) : null,
        );
    }

    /** "KJFK → EGLL", or null when neither end is known. */
    private function route(?string $dpt, ?string $arr): ?string
    {
        if ($dpt === null && $arr === null) {
            return null;
        }

        return ($dpt ?? '—').' → '.($arr ?? '—');
    }
}
