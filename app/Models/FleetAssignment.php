<?php

declare(strict_types=1);

namespace App\Models;

use App\Contracts\Model;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Builder;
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
 *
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
}
