<?php

declare(strict_types=1);

namespace App\Features\Fleet\Data;

/**
 * Subfleets, individual aircraft and groups picked together.
 */
final readonly class FleetSelection
{
    /**
     * @param array<int|string> $subfleetIds
     * @param array<int|string> $aircraftIds
     * @param array<int|string> $groupIds
     */
    public function __construct(
        public array $subfleetIds = [],
        public array $aircraftIds = [],
        public array $groupIds = [],
    ) {}

    public function isEmpty(): bool
    {
        return $this->subfleetIds === [] && $this->aircraftIds === [] && $this->groupIds === [];
    }
}
