<?php

declare(strict_types=1);

namespace App\Features\AircraftHolds\Queries;

use App\Enums\PirepState;
use App\Features\Tour\Models\UserTour;
use App\Models\Aircraft;
use App\Models\Bid;
use App\Models\Pirep;
use App\Models\SimBrief;
use App\Services\BidService;
use App\Services\SimBriefService;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Who a pilot's hold on an aircraft passes to when its holder is done: their
 * flight in progress on it (a tour leg holds nothing of its own), else their
 * oldest bid on it, else their oldest unused flight plan on it. The releasing
 * holder is skipped, and so are the bids of a tour run being released (they go
 * with it) and any candidate whose own hold would already have lapsed.
 */
final readonly class NextHolderForPilot
{
    public function __construct(
        private BidService $bids,
        private SimBriefService $simbrief,
    ) {}

    /**
     * @return array{holder: Model, until: CarbonInterface|null}|null
     */
    public function for(Aircraft $aircraft, int $userId, ?Model $excluding): ?array
    {
        $now = Carbon::now('UTC');

        $pirep = Pirep::query()
            ->where('user_id', $userId)
            ->where('aircraft_id', $aircraft->getKey())
            ->where('state', PirepState::IN_PROGRESS)
            ->when($excluding instanceof Pirep, fn (Builder $query) => $query->whereKeyNot($excluding->getKey()))
            ->oldest()
            ->first();

        if ($pirep instanceof Pirep) {
            return ['holder' => $pirep, 'until' => null];
        }

        $bids = Bid::query()
            ->where('user_id', $userId)
            ->where('aircraft_id', $aircraft->getKey())
            ->when($excluding instanceof Bid, fn (Builder $query) => $query->whereKeyNot($excluding->getKey()))
            ->when($excluding instanceof UserTour, fn (Builder $query) => $query->where(
                fn (Builder $inner) => $inner->whereNull('user_tour_id')->orWhere('user_tour_id', '!=', $excluding->getKey()),
            ))
            ->oldest()
            ->oldest('id')
            ->get();

        foreach ($bids as $bid) {
            $until = $this->bids->bidHoldUntil($bid);

            if (!$until instanceof CarbonInterface || $until->greaterThan($now)) {
                return ['holder' => $bid, 'until' => $until];
            }
        }

        $plans = SimBrief::query()
            ->where('user_id', $userId)
            ->where('aircraft_id', $aircraft->getKey())
            ->whereNull('pirep_id')
            ->when($excluding instanceof SimBrief, fn (Builder $query) => $query->whereKeyNot($excluding->getKey()))
            ->oldest()
            ->oldest('id')
            ->get();

        foreach ($plans as $plan) {
            $until = $this->simbrief->ofpHoldUntil($plan);

            if (!$until instanceof CarbonInterface || $until->greaterThan($now)) {
                return ['holder' => $plan, 'until' => $until];
            }
        }

        return null;
    }
}
