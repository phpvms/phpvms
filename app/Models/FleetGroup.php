<?php

declare(strict_types=1);

namespace App\Models;

use App\Contracts\Model;
use App\Traits\HasFleetAssignments;
use Database\Factories\FleetGroupFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * A reusable set of subfleets and aircraft that flights and bundles can accept.
 *
 * @property int         $id
 * @property string      $name
 * @property string|null $description
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 * @property-read Collection<int, Aircraft> $aircraft
 * @property-read int|null $aircraft_count
 * @property-read Collection<int, FlightBundle> $bundles
 * @property-read int|null $bundles_count
 * @property-read Collection<int, Flight> $flights
 * @property-read int|null $flights_count
 * @property-read Collection<int, Subfleet> $subfleets
 * @property-read int|null $subfleets_count
 *
 * @method static FleetGroupFactory          factory($count = null, $state = [])
 * @method static Builder<static>|FleetGroup live()
 * @method static Builder<static>|FleetGroup newModelQuery()
 * @method static Builder<static>|FleetGroup newQuery()
 * @method static Builder<static>|FleetGroup query()
 *
 * @mixin \Eloquent
 */
class FleetGroup extends Model
{
    /** @use HasFactory<FleetGroupFactory> */
    use HasFactory;

    use HasFleetAssignments;
    use LogsActivity;

    public $table = 'fleet_groups';

    protected $fillable = [
        'name',
        'description',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly($this->fillable)
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    /**
     * Two groups with the same normalized name are the same to an admin.
     * Compared in PHP, because the databases disagree on case: SQLite's lower()
     * only knows unaccented letters.
     */
    public static function normalizeName(?string $name): string
    {
        return Str::lower(Str::squish((string) $name));
    }

    /**
     * Stored without extra spaces, which the unique index would count as
     * another name.
     *
     * @return Attribute<string, string>
     */
    protected function name(): Attribute
    {
        return Attribute::make(
            set: fn (string $name): string => Str::squish($name),
        );
    }

    /**
     * Whether a flight or bundle has this group on its list. Soft-deleted ones
     * count, because their rows also stop the database deleting the group.
     */
    public function isInUse(): bool
    {
        return $this->exists && FleetAssignment::query()->where('group_id', $this->id)->exists();
    }

    /**
     * Groups with a member that is not deleted. An aircraft also needs a live
     * subfleet.
     *
     * @param  Builder<self> $query
     * @return Builder<self>
     */
    #[Scope]
    protected function live(Builder $query): Builder
    {
        return $query->where(fn (Builder $live): Builder => $live
            ->has('subfleets')
            ->orHas('aircraft.subfleet'));
    }

    /**
     * Subfleets this group contains.
     *
     * @return BelongsToMany<Subfleet, $this>
     */
    public function subfleets(): BelongsToMany
    {
        return $this->onlyItsOwnPairs(
            $this->belongsToMany(Subfleet::class, 'fleet_assignments', 'owner_group_id', 'subfleet_id')
        );
    }

    /**
     * Individual aircraft this group contains, without those of its subfleets.
     *
     * @return BelongsToMany<Aircraft, $this>
     */
    public function aircraft(): BelongsToMany
    {
        return $this->onlyItsOwnPairs(
            $this->belongsToMany(Aircraft::class, 'fleet_assignments', 'owner_group_id', 'aircraft_id')
        );
    }

    /**
     * Flights that use this group.
     *
     * @return BelongsToMany<Flight, $this>
     */
    public function flights(): BelongsToMany
    {
        return $this->onlyItsOwnPairs(
            $this->belongsToMany(Flight::class, 'fleet_assignments', 'group_id', 'flight_id')
        );
    }

    /**
     * Bundles that use this group.
     *
     * @return BelongsToMany<FlightBundle, $this>
     */
    public function bundles(): BelongsToMany
    {
        return $this->onlyItsOwnPairs(
            $this->belongsToMany(FlightBundle::class, 'fleet_assignments', 'group_id', 'bundle_id')
        );
    }
}
