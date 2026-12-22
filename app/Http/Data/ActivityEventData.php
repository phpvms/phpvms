<?php

declare(strict_types=1);

namespace App\Http\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One activity feed entry, pre-rendered on the server so the views stay dumb
 * presenters. Built by App\Features\ActivityFeed\Queries\Feed.
 */
#[TypeScript]
final class ActivityEventData extends Data
{
    public function __construct(
        /** The feed entry id, also the :key. */
        public string $id,
        /** The listener key, e.g. 'pirep.started' or 'award.earned'. */
        public string $type,
        /** The whole line, e.g. "Started VMS100"; the page title and API text. */
        public string $title,
        /** The verb phrase on its own, e.g. "started", so views can mute it. */
        public string $action,
        /** What the entry is about, e.g. "VMS100"; empty for "joined". */
        public string $target,
        /** The target's own page (PIREP, tour, flight); null when it has none. */
        public ?string $targetUrl,
        public ?string $subtitle,
        /** ISO-8601 timestamp the feed sorts and renders "x ago" from. */
        public string $timestamp,
        /** Phosphor icon component name for the entry. */
        public string $icon,
        /** The entry's permalink. */
        public string $url,
        /** The pilot's private name, on VA-wide lists; null on their own profile. */
        public ?string $actor = null,
        public ?string $actorUrl = null,
    ) {}
}
