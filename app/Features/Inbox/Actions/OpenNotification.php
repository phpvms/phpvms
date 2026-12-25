<?php

declare(strict_types=1);

namespace App\Features\Inbox\Actions;

use App\Features\Flights\Queries\VisibleFlights;
use App\Features\Inbox\Inbox;
use App\Features\Inbox\Notifications\BidRemoved;
use App\Features\Inbox\Notifications\ReactionAdded;
use App\Features\Reactions\Reactables;
use App\Models\Pirep;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * Marks a notification read and returns where it leads, or null when its PIREP is
 * gone. A removed bid leads to the flight while the pilot can still open it. A hidden or deleted comment is left to the thread, which never shows it.
 */
final readonly class OpenNotification
{
    public function __construct(
        private MarkRead $markRead,
        private VisibleFlights $flights,
    ) {}

    /**
     * @throws ModelNotFoundException when the notification is not this pilot's
     */
    public function handle(User $user, string $id): ?string
    {
        $notification = $this->markRead->handle($user, $id);
        $data = $notification->data;

        if ($notification->type === BidRemoved::class) {
            $flightId = $data['flight_id'] ?? null;

            return $flightId !== null && $this->flights->for($user)->whereKey($flightId)->exists()
                ? route('frontend.flights.show', $flightId, false)
                : route('frontend.flights.bids', [], false);
        }

        if ($notification->type === ReactionAdded::class) {
            return $this->reacted($user, $data);
        }

        if (!Pirep::query()->whereKey($data['pirep_id'] ?? null)->exists()) {
            return null;
        }

        // Reports stored before the inbox have no `url`
        $url = $data['url'] ?? Inbox::commentUrl($data['pirep_id'], (int) $data['comment_id']);

        // This site only: a path, never `//host`
        return str_starts_with((string) $url, '/') && !str_starts_with((string) $url, '//') ? $url : null;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function reacted(User $user, array $data): ?string
    {
        $type = $data['reactable_type'];
        $id = $data['reactable_id'];

        if (Reactables::visibleIds($type, [$id], $user) === []) {
            return null;
        }

        return match ($type) {
            'comment'    => Inbox::commentUrl($data['pirep_id'], (int) $id),
            'pirep'      => route('frontend.pireps.show', $id, false),
            'feed_entry' => route('frontend.feed.show', $id, false),
            // An award reaction goes to its owner only, so the profile is the reader's own
            'user_award' => route('frontend.profile.show.public', $user->id, false).'#award-'.$id,
            default      => null,
        };
    }
}
