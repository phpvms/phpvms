<?php

declare(strict_types=1);

namespace App\Models;

use App\Contracts\Model;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use InvalidArgumentException;
use Override;

/**
 * One row means "this owner accepts this target". The owner is a flight, a
 * bundle or a group; the target is a subfleet, an aircraft or a group.
 *
 * @property int         $id
 * @property string|null $flight_id
 * @property int|null    $bundle_id
 * @property int|null    $owner_group_id
 * @property int|null    $subfleet_id
 * @property int|null    $aircraft_id
 * @property int|null    $group_id
 * @property-read Aircraft|null $aircraft
 * @property-read FleetGroup|null $group
 * @property-read Subfleet|null $subfleet
 *
 * @method static Builder<static>|FleetAssignment live()
 * @method static Builder<static>|FleetAssignment newModelQuery()
 * @method static Builder<static>|FleetAssignment newQuery()
 * @method static Builder<static>|FleetAssignment query()
 *
 * @mixin \Eloquent
 */
#[WithoutTimestamps]
class FleetAssignment extends Model
{
    public $table = 'fleet_assignments';

    protected $fillable = [
        'flight_id',
        'bundle_id',
        'owner_group_id',
        'subfleet_id',
        'aircraft_id',
        'group_id',
    ];

    /**
     * The rules the database also checks, except on SQLite.
     */
    #[Override]
    protected static function booted(): void
    {
        static::saving(function (self $assignment): void {
            $owners = array_filter([$assignment->flight_id, $assignment->bundle_id, $assignment->owner_group_id], filled(...));
            $targets = array_filter([$assignment->subfleet_id, $assignment->aircraft_id, $assignment->group_id], filled(...));

            if (count($owners) !== 1 || count($targets) !== 1) {
                throw new InvalidArgumentException('A fleet assignment needs exactly one owner and one target.');
            }

            if ($assignment->owner_group_id !== null && $assignment->group_id !== null) {
                throw new InvalidArgumentException('A fleet group cannot contain a group.');
            }
        });
    }

    /** @return BelongsTo<Subfleet, $this> */
    public function subfleet(): BelongsTo
    {
        return $this->belongsTo(Subfleet::class);
    }

    /** @return BelongsTo<Aircraft, $this> */
    public function aircraft(): BelongsTo
    {
        return $this->belongsTo(Aircraft::class);
    }

    /** @return BelongsTo<FleetGroup, $this> */
    public function group(): BelongsTo
    {
        return $this->belongsTo(FleetGroup::class);
    }

    /**
     * Entries that count, as FleetResolver sees them: the target is not
     * deleted, an aircraft's subfleet neither, and a group has a live member.
     *
     * @param  Builder<self> $query
     * @return Builder<self>
     */
    #[Scope]
    protected function live(Builder $query): Builder
    {
        return $query->where(fn (Builder $live): Builder => $live
            ->has('subfleet')
            ->orHas('aircraft.subfleet')
            ->orWhereHas('group', fn (Builder $group): Builder => $group->live()));
    }
}
