<?php

namespace App\Models;

use App\Contracts\Model;
use App\Observers\AirportObserver;
use App\Services\AirportService;
use App\Traits\ExpensableTrait;
use App\Traits\FilesTrait;
use Database\Factories\AirportFactory;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\WithoutIncrementing;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Carbon;
use Kyslik\ColumnSortable\Sortable;
use Override;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Class Airport
 *
 * @property string      $id
 * @property string|null $iata
 * @property string      $icao
 * @property string      $name
 * @property string|null $location
 * @property string|null $region
 * @property string|null $country
 * @property string|null $timezone
 * @property bool        $hub
 * @property string|null $notes
 * @property float|null  $lat
 * @property float|null  $lon
 * @property int|null    $elevation
 * @property float|null  $ground_handling_cost
 * @property float|null  $fuel_100ll_cost
 * @property float|null  $fuel_jeta_cost
 * @property float|null  $fuel_mogas_cost
 * @property Carbon|null $deleted_at
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 * @property-read Collection<int, Aircraft> $aircraft
 * @property-read int|null $aircraft_count
 * @property-read Collection<int, Flight> $arrivals
 * @property-read int|null $arrivals_count
 * @property-read Collection<int, Flight> $departures
 * @property-read int|null $departures_count
 * @property-read string $description
 * @property-read Collection<int, Expense> $expenses
 * @property-read int|null $expenses_count
 * @property-read Collection<int, Airline> $airlines
 * @property-read int|null $airlines_count
 * @property-read Collection<int, File> $files
 * @property-read int|null $files_count
 * @property-read string $full_name
 * @property-read Collection<int, User> $pilots
 * @property-read int|null $pilots_count
 * @property mixed $tz
 * @property-read Collection<int, User> $users
 * @property-read int|null $users_count
 *
 * @method static Builder<static>|Airport active()
 * @method static Builder<static>|Airport byHub()
 * @method static AirportFactory          factory($count = null, $state = [])
 * @method static Builder<static>|Airport hubFor(int|string|null $airlineId)
 * @method static Builder<static>|Airport inUse()
 * @method static Builder<static>|Airport newModelQuery()
 * @method static Builder<static>|Airport newQuery()
 * @method static Builder<static>|Airport onlyTrashed()
 * @method static Builder<static>|Airport orderByIcao()
 * @method static Builder<static>|Airport query()
 * @method static Builder<static>|Airport sortable($defaultParameters = null)
 * @method static Builder<static>|Airport whereCountry($value)
 * @method static Builder<static>|Airport whereDeletedAt($value)
 * @method static Builder<static>|Airport whereElevation($value)
 * @method static Builder<static>|Airport whereFuel100llCost($value)
 * @method static Builder<static>|Airport whereFuelJetaCost($value)
 * @method static Builder<static>|Airport whereFuelMogasCost($value)
 * @method static Builder<static>|Airport whereGroundHandlingCost($value)
 * @method static Builder<static>|Airport whereHub($value)
 * @method static Builder<static>|Airport whereIata($value)
 * @method static Builder<static>|Airport whereIcao($value)
 * @method static Builder<static>|Airport whereId($value)
 * @method static Builder<static>|Airport whereLat($value)
 * @method static Builder<static>|Airport whereLocation($value)
 * @method static Builder<static>|Airport whereLon($value)
 * @method static Builder<static>|Airport whereName($value)
 * @method static Builder<static>|Airport whereNotes($value)
 * @method static Builder<static>|Airport whereRegion($value)
 * @method static Builder<static>|Airport whereTimezone($value)
 * @method static Builder<static>|Airport withTrashed(bool $withTrashed = true)
 * @method static Builder<static>|Airport withoutTrashed()
 *
 * @mixin \Eloquent
 */
#[ObservedBy(AirportObserver::class)]
#[WithoutIncrementing]
#[WithoutTimestamps]
class Airport extends Model
{
    use ExpensableTrait;
    use FilesTrait;

    /** @use HasFactory<AirportFactory> */
    use HasFactory;

    use LogsActivity;
    use SoftDeletes;
    use Sortable;

    public $table = 'airports';

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'iata',
        'icao',
        'name',
        'location',
        'region',
        'country',
        'lat',
        'lon',
        'elevation',
        'hub',
        'timezone',
        'tz',
        'ground_handling_cost',
        'fuel_100ll_cost',
        'fuel_jeta_cost',
        'fuel_mogas_cost',
        'notes',
    ];

    public array $sortable = [
        'id',
        'iata',
        'icao',
        'name',
        'hub',
        'notes',
        'elevation',
        'location',
        'region',
        'country',
    ];

    /**
     * Capitalize the ICAO.
     *
     * This used to write `id` as well, which made an airport id a copy of its
     * ICAO and nothing else -- an id wider than the `icao` column could not be
     * created through the model at all, and `AirportObserver::updating()`
     * re-derived the primary key from the ICAO on every save. Seeding the id
     * from the ICAO is a create-time default and lives in the observer now, so
     * an id supplied by the caller survives both the create and later edits.
     */
    public function icao(): Attribute
    {
        return Attribute::make(
            set: fn (?string $icao): string => strtoupper((string) $icao)
        );
    }

    /**
     * Capitalize the IATA code
     */
    public function iata(): Attribute
    {
        return Attribute::make(
            set: fn (?string $iata): string => strtoupper((string) $iata)
        );
    }

    /**
     * Return full name like:
     * KJFK - John F Kennedy
     */
    public function fullName(): Attribute
    {
        return Attribute::make(
            get: fn (mixed $_, array $attrs): string => $this->icao.' - '.$this->name
        );
    }

    /**
     * Return full description like:
     * KJFK/JFK - John F Kennedy (hub)
     */
    public function description(): Attribute
    {
        return Attribute::make(
            get: fn (mixed $_, array $attrs): string => $attrs['icao']
                .(empty($attrs['iata']) ? '' : '/'.$attrs['iata'])
                .' - '.$attrs['name']
                .($attrs['hub'] ? ' (hub)' : '')
        );
    }

    /**
     * Shortcut for timezone
     */
    public function tz(): Attribute
    {
        return Attribute::make(
            get: fn (mixed $_, array $attrs) => $attrs['timezone'],
            set: fn (?string $value): array => [
                'timezone' => $value,
            ]
        );
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly($this->fillable)
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    /**
     * Relationships
     */
    public function departures(): HasMany
    {
        return $this->hasMany(Flight::class, 'dpt_airport_id');
    }

    public function arrivals(): HasMany
    {
        return $this->hasMany(Flight::class, 'arr_airport_id');
    }

    public function aircraft(): HasMany
    {
        return $this->hasMany(Aircraft::class, 'airport_id');
    }

    public function pilots(): HasMany
    {
        // Users currently at this airport
        return $this->hasMany(User::class, 'curr_airport_id');
    }

    public function users(): HasMany
    {
        // Users based at this airport
        return $this->hasMany(User::class, 'home_airport_id');
    }

    /**
     * The airlines this hub is for. None means it is open to every airline.
     *
     * @return BelongsToMany<Airline, $this>
     */
    public function airlines(): BelongsToMany
    {
        return $this->belongsToMany(Airline::class, 'airline_hub', 'airport_id', 'airline_id');
    }

    /**
     * Set the airlines, keeping links to deleted ones for when they are restored.
     *
     * @param iterable<array-key, int|string> $airlineIds
     */
    public function syncAirlines(iterable $airlineIds): void
    {
        $this->airlines()->sync($this->airlines()->onlyTrashed()->pluck('airlines.id')->merge($airlineIds));
    }

    /**
     * Marker scope. Airport has no `status`/`active` column, so this is
     * equivalent to the SoftDeletes default (excludes trashed).
     *
     * Reserved for cross-model consistency — Phase 4 (User domain) and
     * Phase 6 (Flight domain) will add `active()` scopes to `User`,
     * `Airline`, and other models, at which point reading
     * `Airport::active()` will match the convention naturally.
     */
    #[Scope]
    protected function active(Builder $q): Builder
    {
        return $q->whereNull('deleted_at');
    }

    /**
     * Airports that any row points to, soft-deleted rows included: those can
     * be restored, and need their airport then.
     */
    #[Scope]
    protected function inUse(Builder $q): Builder
    {
        return $q->where(function (Builder $used): void {
            foreach (AirportService::AIRPORT_ID_COLUMNS as $table => $columns) {
                foreach ($columns as $column) {
                    $used->orWhereExists(fn (QueryBuilder $query): QueryBuilder => $query
                        ->selectRaw('1')
                        ->from($table)
                        ->whereColumn($table.'.'.$column, 'airports.id'));
                }
            }
        });
    }

    /**
     * Filter to hub airports only.
     */
    #[Scope]
    protected function byHub(Builder $q): Builder
    {
        return $q->where('hub', true);
    }

    /**
     * Hubs a pilot of this airline can have as their home: the airline's own,
     * and those with no airlines.
     */
    #[Scope]
    protected function hubFor(Builder $q, int|string|null $airlineId): Builder
    {
        return $q->where('hub', true)->where(fn (Builder $open): Builder => $open
            ->whereDoesntHave('airlines')
            ->orWhereHas('airlines', fn (Builder $airlines): Builder => $airlines->where('airlines.id', $airlineId)));
    }

    /**
     * The hub to select for the pilot when their airline leaves no choice.
     */
    public static function onlyHubFor(int|string|null $airlineId): ?self
    {
        $hubs = static::query()->hubFor($airlineId)->limit(2)->get();

        return $hubs->count() === 1 ? $hubs->first() : null;
    }

    /**
     * Order results by ICAO ascending.
     */
    #[Scope]
    protected function orderByIcao(Builder $q): Builder
    {
        return $q->orderBy('icao', 'asc');
    }

    /**
     * URLs typically use a lowercase ICAO (e.g. /api/airports/kjfk) but
     * the table stores ICAO uppercased. Override the default Eloquent
     * route binding so case-insensitive lookups resolve correctly.
     */
    #[Override]
    public function resolveRouteBinding($value, $field = null): ?\Illuminate\Database\Eloquent\Model
    {
        // A catalog airport's id is not its ICAO, and the API hands out the ICAO.
        return $this->resolveRouteBindingQuery($this, strtoupper((string) $value), $field)->first()
            ?? ($field === null ? app(AirportService::class)->findAirport((string) $value) : null);
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'lat'                  => 'float',
            'lon'                  => 'float',
            'elevation'            => 'integer',
            'hub'                  => 'boolean',
            'ground_handling_cost' => 'float',
            'fuel_100ll_cost'      => 'float',
            'fuel_jeta_cost'       => 'float',
            'fuel_mogas_cost'      => 'float',
        ];
    }
}
