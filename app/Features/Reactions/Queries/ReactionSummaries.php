<?php

declare(strict_types=1);

namespace App\Features\Reactions\Queries;

use App\Features\Reactions\Models\UserReaction;
use App\Features\Reactions\Reactables;
use App\Features\Reactions\Reaction;
use App\Models\Airline;
use App\Models\User;

/**
 * Counts and own reactions for the bars of one request (bound `scoped`). A page
 * preloads every thing it lists, so the bars never query one by one.
 */
final class ReactionSummaries
{
    /** @var array<string, list<array{key: string, count: int, mine: bool}>|null> null: the viewer may not see it */
    private array $loaded = [];

    /** @var array<int, Airline|null> */
    private array $airlines = [];

    /** @var array<int, string> */
    private array $pickers = [];

    /**
     * @param array<int|string> $ids
     */
    public function preload(string $type, array $ids, ?User $viewer): void
    {
        $ids = array_values(array_filter(
            array_unique(array_map(strval(...), $ids)),
            fn (string $id): bool => !array_key_exists($this->cacheKey($type, $id, $viewer), $this->loaded),
        ));

        if ($ids === []) {
            return;
        }

        $visible = Reactables::visibleIds($type, $ids, $viewer);

        foreach ($ids as $id) {
            $this->loaded[$this->cacheKey($type, $id, $viewer)] = in_array($id, $visible, true) ? [] : null;
        }

        if ($visible === []) {
            return;
        }

        $rows = UserReaction::query()->toBase()
            ->where('reactable_type', $type)
            ->whereIn('reactable_id', $visible)
            ->selectRaw('reactable_id, reaction, count(*) as total, sum(case when user_id = ? then 1 else 0 end) as mine', [$viewer->id ?? 0])
            ->groupBy('reactable_id', 'reaction')
            ->get();

        $this->loadAirlines($rows->pluck('reaction')->all());

        // Enum order first, then airlines
        $order = array_flip(array_column(Reaction::cases(), 'value'));

        foreach ($rows->sortBy(fn (object $row): array => [$order[$row->reaction] ?? count($order), $row->reaction]) as $row) {
            $this->loaded[$this->cacheKey($type, (string) $row->reactable_id, $viewer)][] = [
                'key'   => $row->reaction,
                'count' => (int) $row->total,
                'mine'  => (int) $row->mine > 0,
            ];
        }
    }

    /**
     * @return list<array{key: string, count: int, mine: bool}>|null
     */
    public function get(string $type, string $id, ?User $viewer): ?array
    {
        $this->preload($type, [$id], $viewer);

        return $this->loaded[$this->cacheKey($type, $id, $viewer)];
    }

    public function forget(string $type, string $id, ?User $viewer): void
    {
        unset($this->loaded[$this->cacheKey($type, $id, $viewer)]);
    }

    /**
     * How one key looks. Null for an airline that no longer exists.
     *
     * @return array{label: string, alt: string, image: ?string}|null
     */
    public function face(string $key): ?array
    {
        if ($reaction = Reaction::tryFrom($key)) {
            $label = __('reactions.names.'.$reaction->value);

            return ['label' => $label, 'alt' => $reaction->emoji(), 'image' => $reaction->image()];
        }

        $this->loadAirlines([$key]);
        $airline = $this->airlines[(int) substr($key, strlen(Reaction::AIRLINE_PREFIX))] ?? null;

        return $airline === null ? null : ['label' => $airline->name, 'alt' => $airline->icao, 'image' => $airline->logo_url];
    }

    /** The picker popup's HTML, the same for every bar on a page. */
    public function picker(User $viewer): string
    {
        return $this->pickers[$viewer->id] ??= view('livewire.reactions.picker', [
            'options' => collect(Reaction::keysFor($viewer))
                ->mapWithKeys(fn (string $key): array => [$key => $this->face($key)])
                ->all(),
        ])->render();
    }

    /** @param array<string> $keys */
    private function loadAirlines(array $keys): void
    {
        $missing = collect($keys)
            ->filter(fn (string $key): bool => str_starts_with($key, Reaction::AIRLINE_PREFIX))
            ->map(fn (string $key): int => (int) substr($key, strlen(Reaction::AIRLINE_PREFIX)))
            ->unique()
            ->reject(fn (int $id): bool => array_key_exists($id, $this->airlines));

        if ($missing->isEmpty()) {
            return;
        }

        $found = Airline::query()->withTrashed()->with('logoAsset')->findMany($missing)->keyBy('id');

        foreach ($missing as $id) {
            $this->airlines[$id] = $found->get($id);
        }
    }

    private function cacheKey(string $type, string $id, ?User $viewer): string
    {
        return ($viewer->id ?? 0).'|'.$type.':'.$id;
    }
}
