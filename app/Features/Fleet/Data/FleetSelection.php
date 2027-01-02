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

    /**
     * Equal for two selections of the same things, whatever their order, such
     * as `s1,s2|a3`.
     */
    public function signature(): string
    {
        $parts = [];

        foreach (['s' => $this->subfleetIds, 'a' => $this->aircraftIds, 'g' => $this->groupIds] as $prefix => $ids) {
            $ids = array_unique(array_map(intval(...), $ids));
            sort($ids);
            $parts[] = implode(',', array_map(fn (int $id): string => $prefix.$id, $ids));
        }

        return implode('|', array_filter($parts));
    }

    public static function fromSignature(string $signature): self
    {
        $ids = ['s' => [], 'a' => [], 'g' => []];

        foreach (preg_split('/[,|]/', $signature, flags: PREG_SPLIT_NO_EMPTY) ?: [] as $entry) {
            $ids[$entry[0]][] = (int) substr($entry, 1);
        }

        return new self($ids['s'], $ids['a'], $ids['g']);
    }
}
