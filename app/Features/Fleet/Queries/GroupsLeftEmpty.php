<?php

declare(strict_types=1);

namespace App\Features\Fleet\Queries;

use App\Features\Fleet\Data\FleetSelection;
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
final class GroupsLeftEmpty
{
    /**
     * @param  array<int|string> $groupIds
     * @return list<string>      their names
     */
    public function without(array $groupIds, FleetSelection $removed): array
    {
        return FleetGroup::query()
            ->whereKey($groupIds)
            ->whereIn('id', FleetAssignment::query()->whereNotNull('group_id')->select('group_id'))
            ->where(fn (Builder $live): Builder => $live
                ->has('subfleets')
                ->orWhereHas('aircraft', fn (Builder $aircraft): Builder => $aircraft->has('subfleet')))
            ->whereDoesntHave('subfleets', fn (Builder $subfleets): Builder => $subfleets
                ->whereIntegerNotInRaw(new Subfleet()->getQualifiedKeyName(), $removed->subfleetIds))
            ->whereDoesntHave('aircraft', fn (Builder $aircraft): Builder => $aircraft
                ->has('subfleet')
                ->whereIntegerNotInRaw(new Aircraft()->getQualifiedKeyName(), $removed->aircraftIds))
            ->orderBy('name')
            ->pluck('name')
            ->all();
    }
}
