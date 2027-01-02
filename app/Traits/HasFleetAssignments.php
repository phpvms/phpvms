<?php

declare(strict_types=1);

namespace App\Traits;

use App\Contracts\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * For both ends of `fleet_assignments`: the flights, bundles and groups that
 * accept something, and the subfleets, aircraft and groups they accept.
 */
trait HasFleetAssignments
{
    /**
     * Keep a relation to the rows that pair its own two columns.
     *
     * Every kind of pair shares the table, so without the related column a bare
     * `detach()` or a `sync()` would remove the other kinds too. The model's own
     * column matters while it is not saved: its null key compiles to `is null`,
     * which matches the rows of every other kind of owner.
     *
     * @template TRelated of Model
     * @template TDeclaring of Model
     *
     * @param  BelongsToMany<TRelated, TDeclaring> $relation
     * @return BelongsToMany<TRelated, TDeclaring>
     */
    protected function onlyItsOwnPairs(BelongsToMany $relation): BelongsToMany
    {
        return $relation
            ->wherePivotNotNull($relation->getForeignPivotKeyName())
            ->wherePivotNotNull($relation->getRelatedPivotKeyName());
    }
}
