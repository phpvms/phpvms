<?php

declare(strict_types=1);

namespace App\Http\Controllers\Frontend;

use App\Contracts\Controller;
use App\Enums\PirepState;
use App\Exceptions\PageNotFound;
use App\Exceptions\Unauthorized;
use App\Features\ActivityFeed\Queries\Feed;
use App\Http\Data\ActivityEventData;
use App\Http\Data\ActivityFeedData;
use App\Models\Pirep;
use App\Models\User;
use Exception;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;

/**
 * The VA-wide activity feed as JSON (GET /api/activity) and one
 * entry's permalink page (GET /feed/{id}). Reads App\Features\ActivityFeed.
 */
final class FeedController extends Controller
{
    public function __construct(private readonly Feed $feed) {}

    public function index(): ActivityFeedData
    {
        $viewer = Auth::user();

        return new ActivityFeedData(
            flyingNow: Pirep::whereIn('state', [PirepState::IN_PROGRESS, PirepState::PAUSED])->distinct()->count('user_id'),
            events: $this->feed->latest($viewer instanceof User ? $viewer : null),
        );
    }

    /**
     * A guest asking for an entry they may not see gets the login redirect,
     * like a private news item; anything else hidden is a 404.
     */
    public function show(int $id): View
    {
        $viewer = Auth::user();
        $event = $this->feed->find($id, $viewer instanceof User ? $viewer : null);

        if (!$event instanceof ActivityEventData && !$viewer instanceof User) {
            throw new Unauthorized(new Exception('You must be logged in to view this page'));
        }

        if (!$event instanceof ActivityEventData) {
            throw new PageNotFound(new Exception('Feed entry not found'));
        }

        return view('feed.show', ['event' => $event]);
    }
}
