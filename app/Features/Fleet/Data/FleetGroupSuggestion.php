<?php

declare(strict_types=1);

namespace App\Features\Fleet\Data;

/**
 * A list that several flights repeat and that could become a fleet group.
 */
final readonly class FleetGroupSuggestion
{
    public function __construct(
        public string $signature,
        public FleetSelection $contents,
        public int $flightCount,
        public ?string $suggestedName,
        public ?int $existingGroupId,
    ) {}
}
