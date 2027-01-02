<?php

declare(strict_types=1);

namespace App\Features\Fleet\Queries;

use App\Features\Fleet\Data\FleetSelection;
use App\Features\Fleet\Enums\FleetOwner;
use App\Models\Aircraft;
use App\Models\FleetAssignment;
use App\Models\FleetGroup;
use App\Models\Subfleet;
use Illuminate\Database\Eloquent\Builder;

/**
 * Finds the groups in use that would lose their last live member, which makes
 * flights that accept nothing else fall back. Counts as live what
 * FleetResolver does: a deleted subfleet takes its aircraft with it.
 */
final readonly class GroupsLeftEmpty
{
    public function __construct(private ListsLeftEmpty $lists) {}

    /**
     * When these members are taken out of these groups.
     *
     * @param  array<int|string> $groupIds
     * @return list<string>      their names
     */
    public function without(array $groupIds, FleetSelection $removed): array
    {
        return $this->inUse()
            ->whereKey($groupIds)
            ->live()
            ->whereDoesntHave('subfleets', fn (Builder $subfleets): Builder => $subfleets
                ->whereIntegerNotInRaw(new Subfleet()->getQualifiedKeyName(), $removed->subfleetIds))
            ->whereDoesntHave('aircraft', fn (Builder $aircraft): Builder => $aircraft
                ->has('subfleet')
                ->whereIntegerNotInRaw(new Aircraft()->getQualifiedKeyName(), $removed->aircraftIds))
            ->orderBy('name')
            ->pluck('name')
            ->all();
    }

    /**
     * When these subfleets and aircraft are deleted, whichever groups hold them.
     *
     * @return list<string> their names
     */
    public function whenDeleted(FleetSelection $deleted): array
    {
        return $this->inUse()
            ->whereIn('id', $this->lists->ownersEmptied(FleetOwner::Group, $deleted))
            ->orderBy('name')
            ->pluck('name')
            ->all();
    }

    /**
     * @return Builder<FleetGroup>
     */
    private function inUse(): Builder
    {
        return FleetGroup::query()
            ->whereIn('id', FleetAssignment::query()->whereNotNull('group_id')->select('group_id'));
    }
}
