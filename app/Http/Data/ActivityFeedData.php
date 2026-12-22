<?php

declare(strict_types=1);

namespace App\Http\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Payload for GET /api/activity (FeedController@index): a live "pilots flying
 * now" count plus the latest feed entries across the VA, newest first.
 */
#[TypeScript]
final class ActivityFeedData extends Data
{
    /**
     * @param list<ActivityEventData> $events
     */
    public function __construct(
        public int $flyingNow,
        public array $events,
    ) {}
}
