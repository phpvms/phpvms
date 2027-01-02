<?php

namespace App\Models;

use App\Casts\DistanceCast;
use App\Contracts\Model;
use App\Enums\FlightType;
use App\Observers\FlightObserver;
use App\Support\Days;
use App\Traits\HasAirportCodes;
use App\Traits\HasFleetAssignments;
use App\Traits\HasNanoIds;
use BackedEnum;
use Closure;
use Database\Factories\FlightFactory;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\WithoutIncrementing;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Kyslik\ColumnSortable\Sortable;
use LogicException;
use Override;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;
use Stringable;
use UnitEnum;

/**
 * @property string            $id
 * @property int|null          $bundle_id
 * @property FlightBundle|null $bundle
 * @property int               $airline_id
 * @property int               $flight_number
 * @property string|null       $callsign
 * @property-read string|null  $route_code
 * @property-write mixed        $route_code
 * @property-read int|null     $route_leg
 * @property-write mixed        $route_leg
 * @property string|null $dpt_airport_id
 * @property string|null $arr_airport_id
 * @property string|null $alt_airport_id
 * @property string|null $dpt_time
 * @property string|null $arr_time
 * @property Carbon|null $departure_time
 * @property Carbon|null $arrival_time
 * @property int|null    $level
 * @property mixed|null  $distance
 * @property int|null    $flight_time
 * @property FlightType  $flight_type
 * @property float|null  $load_factor
 * @property float|null  $load_factor_variance
 * @property string|null $route
 * @property float|null  $pilot_pay
 * @property string|null $notes
 * @property int|null    $scheduled
 * @property int|null    $days
 * @property Carbon|null $start_date
 * @property Carbon|null $end_date
 * @property bool        $has_bid
 * @property bool        $enabled
 * @property bool        $visible
 * @property int|null    $event_id
 * @property int|null    $user_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property string|null $owner_type
 * @property string|null $owner_id
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 * @property-read Airline|null $airline
 * @property-read Airport|null $alt_airport
 * @property-read Airport|null $arr_airport
 * @property-read Collection<int, Aircraft> $assignedAircraft
 * @property-read int|null $assigned_aircraft_count
 * @property-read string $atc
 * @property-read Airport|null $dpt_airport
 * @property-read Event|null $event
 * @property-read Collection<int, Fare> $fares
 * @property-read int|null $fares_count
 * @property-read Collection<int, FlightFieldValue> $field_values
 * @property-read int|null $field_values_count
 * @property-read Collection<int, FleetAssignment> $fleetAssignments
 * @property-read int|null $fleet_assignments_count
 * @property-read Collection<int, FleetGroup> $fleetGroups
 * @property-read int|null $fleet_groups_count
 * @property-read string $ident
 * @property-read \Illuminate\Database\Eloquent\Model|\Eloquent|null $owner
 * @property-read SimBrief|null $simbrief
 * @property-read Collection<int, Subfleet> $subfleets
 * @property-read int|null $subfleets_count
 * @property-read User|null $user
 *
 * @method static Builder<static>|Flight active()
 * @method static Builder<static>|Flight distanceAtLeast(int $distance)
 * @method static Builder<static>|Flight distanceAtMost(int $distance)
 * @method static FlightFactory          factory($count = null, $state = [])
 * @method static Builder<static>|Flight flightTimeAtLeast(int $minutes)
 * @method static Builder<static>|Flight flightTimeAtMost(int $minutes)
 * @method static Builder<static>|Flight forAirline(int $airlineId)
 * @method static Builder<static>|Flight forTypeRating(int $typeRatingId)
 * @method static Builder<static>|Flight fromAirport(string $airportId)
 * @method static Builder<static>|Flight newModelQuery()
 * @method static Builder<static>|Flight newQuery()
 * @method static Builder<static>|Flight onlyTrashed()
 * @method static Builder<static>|Flight query()
 * @method static Builder<static>|Flight sortable($defaultParameters = null)
 * @method static Builder<static>|Flight toAirport(string $airportId)
 * @method static Builder<static>|Flight visible()
 * @method static Builder<static>|Flight whereEnabled($value)
 * @method static Builder<static>|Flight whereAirlineId($value)
 * @method static Builder<static>|Flight whereAltAirportId($value)
 * @method static Builder<static>|Flight whereArrAirportId($value)
 * @method static Builder<static>|Flight whereArrTime($value)
 * @method static Builder<static>|Flight whereCallsign($value)
 * @method static Builder<static>|Flight whereCreatedAt($value)
 * @method static Builder<static>|Flight whereDays($value)
 * @method static Builder<static>|Flight whereDeletedAt($value)
 * @method static Builder<static>|Flight whereDistance($value)
 * @method static Builder<static>|Flight whereDptAirportId($value)
 * @method static Builder<static>|Flight whereDptTime($value)
 * @method static Builder<static>|Flight whereEndDate($value)
 * @method static Builder<static>|Flight whereEventId($value)
 * @method static Builder<static>|Flight whereFlightNumber($value)
 * @method static Builder<static>|Flight whereFlightTime($value)
 * @method static Builder<static>|Flight whereFlightType($value)
 * @method static Builder<static>|Flight whereHasBid($value)
 * @method static Builder<static>|Flight whereId($value)
 * @method static Builder<static>|Flight whereLevel($value)
 * @method static Builder<static>|Flight whereLoadFactor($value)
 * @method static Builder<static>|Flight whereLoadFactorVariance($value)
 * @method static Builder<static>|Flight whereNotes($value)
 * @method static Builder<static>|Flight whereOwnerId($value)
 * @method static Builder<static>|Flight whereOwnerType($value)
 * @method static Builder<static>|Flight wherePilotPay($value)
 * @method static Builder<static>|Flight whereRoute($value)
 * @method static Builder<static>|Flight whereRouteCode($value)
 * @method static Builder<static>|Flight whereRouteLeg($value)
 * @method static Builder<static>|Flight whereScheduled($value)
 * @method static Builder<static>|Flight whereStartDate($value)
 * @method static Builder<static>|Flight whereUpdatedAt($value)
 * @method static Builder<static>|Flight whereUserId($value)
 * @method static Builder<static>|Flight whereVisible($value)
 * @method static Builder<static>|Flight withFlightType(string $type)
 * @method static Builder<static>|Flight withIcaoType(string $icao)
 * @method static Builder<static>|Flight withSubfleet(int $subfleetId)
 * @method static Builder<static>|Flight withTrashed(bool $withTrashed = true)
 * @method static Builder<static>|Flight withoutTrashed()
 *
 * @mixin \Eloquent
 */
#[ObservedBy(FlightObserver::class)]
#[WithoutIncrementing]
class Flight extends Model
{
    use HasAirportCodes;

    /** @use HasFactory<FlightFactory> */
    use HasFactory;

    use HasFleetAssignments;
    use HasNanoIds;
    use LogsActivity;
    use SoftDeletes;
    use Sortable;

    public $table = 'flights';

    public int|float|string|null $hours = null;

    public int|float|string|null $minutes = null;

    protected $fillable = [
        'id',
        'bundle_id',
        'airline_id',
        'flight_number',
        'callsign',
        'route_code',
        'route_leg',
        'dpt_airport_id',
        'arr_airport_id',
        'alt_airport_id',
        'dpt_time',
        'arr_time',
        'departure_time',
        'arrival_time',
        'days',
        'level',
        'distance',
        'flight_time',
        'flight_type',
        'load_factor',
        'load_factor_variance',
        'pilot_pay',
        'route',
        'notes',
        'start_date',
        'end_date',
        'has_bid',
        'enabled',
        'visible',
        'event_id',
        'user_id',
        'owner_type',
        'owner_id',
    ];

    public array $sortable = [
        'airline_id',
        'flight_number',
        'callsign',
        'route_code',
        'route_leg',
        'dpt_airport_id',
        'arr_airport_id',
        'alt_airport_id',
        'dpt_time',
        'arr_time',
        'distance',
        'notes',
        'flight_time',
        'flight_type',
        'event_id',
        'user_id',
    ];

    public array $sortableAs = [
        'subfleets_count',
        'fares_count',
    ];

    /**
     * An unknown code from an ACARS client or an import would break every page that shows it.
     */
    protected function flightType(): Attribute
    {
        return Attribute::set(fn (mixed $value): string => ($value instanceof FlightType ? $value : FlightType::tryFrom((string) $value) ?? FlightType::SCHED_PAX)->value);
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'flight_number'  => 'integer',
            'days'           => 'integer',
            'level'          => 'integer',
            'distance'       => DistanceCast::class,
            'flight_time'    => 'integer',
            'flight_type'    => FlightType::class,
            'departure_time' => 'datetime:H:i:s',
            'arrival_time'   => 'datetime:H:i:s',
            'start_date'     => 'datetime',
            'end_date'       => 'datetime',
            // `load_factor` and `load_factor_variance` double casts are handled by
            // their Attribute mutators so blank string inputs canonicalize to NULL
            // rather than causing MySQL strict-mode errors on DECIMAL columns.
            'pilot_pay' => 'float',
            'has_bid'   => 'boolean',
            // `route_leg` int cast is handled by the routeLeg() Attribute
            // mutator so empty / '0' inputs canonicalize to NULL rather than 0.
            'enabled'   => 'boolean',
            'visible'   => 'boolean',
            'event_id'  => 'integer',
            'user_id'   => 'integer',
            'bundle_id' => 'integer',
        ];
    }

    /**
     * Return all of the flights on any given day(s) of the week
     * Search using bitmasks
     *
     * @param  int[]           $days List of Days::* bitmask constants
     * @return Builder<Flight>
     */
    public static function findByDays(array $days): Builder
    {
        /** @noinspection DynamicInvocationViaScopeResolutionInspection */
        $flights = self::where('enabled', true);
        foreach ($days as $day) {
            $flights = $flights->whereRaw('(days & ?) > 0', [$day]);
        }

        return $flights;
    }

    /**
     * Get the flight ident, e.,g JBU1900/C.nn/L.yy
     */
    public function ident(): Attribute
    {
        return Attribute::make(
            get: function (mixed $_, array $attrs): string {
                $flight_id = optional($this->airline)->code;
                $flight_id .= $this->flight_number;

                if (filled($this->route_code)) {
                    $flight_id .= '/C.'.$this->route_code;
                }

                if (filled($this->route_leg)) {
                    $flight_id .= '/L.'.$this->route_leg;
                }

                return $flight_id;
            }
        );
    }

    /**
     * Get the flight atc callsign, JBU1900 or JBU8FK
     */
    public function atc(): Attribute
    {
        return Attribute::make(
            get: function (mixed $_, array $attrs): string {
                $flight_atc = optional($this->airline)->icao;

                if (!empty($this->callsign)) {
                    $flight_atc .= $this->callsign;
                } else {
                    $flight_atc .= $this->flight_number;
                }

                return $flight_atc;
            }
        );
    }

    /**
     * Trim the departure airport id at write time.
     *
     * This used to upper-case it as well, on the assumption that the column
     * holds an ICAO code. It holds a foreign key to `airports.id`, and an id
     * is matched as given -- folding its case mangled any id that was not
     * already upper-case, so the row stopped matching the airport it names.
     * Trimming stays: no id has leading or trailing whitespace, and callers
     * pass values straight out of a form or a CSV.
     */
    protected function dptAirportId(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value): ?string => $value === null
                ? null
                : trim($value),
        );
    }

    /**
     * Trim the arrival airport id at write time. Same reasoning as
     * `dptAirportId()`.
     */
    protected function arrAirportId(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value): ?string => $value === null
                ? null
                : trim($value),
        );
    }

    /**
     * Canonicalize `route_code` to NULL when the input is empty / '0' / 0.
     *
     * Single source of truth for the strict-duplicate namespace: a missing
     * `route_code` is stored as NULL, never as '' or '0'. The `flights._dup_key`
     * generated column (UNIQUE index `flights_dup_key_unique`) depends on this
     * canonicalization so the index key is deterministic across historical and
     * new rows.
     *
     * Applies on `$flight->route_code = X` and during `$flight->fill([...])`.
     * `Model::insert()` (used by the RouteForge bulk-insert path) calls
     * `fill()` first inside `RouteForgeService::buildFlightAttrs()`, so this
     * mutator is in effect for that path as well.
     */
    protected function routeCode(): Attribute
    {
        return Attribute::make(
            set: fn (mixed $value): ?string => self::canonicalizeRoutePart($value),
        );
    }

    /**
     * Canonicalize `route_leg` to NULL when the input is empty / '0' / 0,
     * otherwise cast to int.
     *
     * Replaces the legacy `'route_leg' => 'integer'` cast, which converted
     * empty strings to `0` and broke the strict-duplicate namespace (two rows
     * with `route_leg = '' and route_leg = 0` would store as the same `0`,
     * blocking distinct "absent" vs "leg-zero" semantics; in practice the
     * codebase has no leg-zero so collapsing both to NULL is correct).
     */
    protected function routeLeg(): Attribute
    {
        return Attribute::make(
            get: static fn (mixed $value): ?int => $value === null ? null : (int) $value,
            set: static function (mixed $value): ?int {
                $canonical = self::canonicalizeRoutePart($value);

                return $canonical === null ? null : (int) $canonical;
            },
        );
    }

    /**
     * Canonicalize `load_factor` — convert blank strings to null
     * so MySQL strict mode doesn't reject them for the DECIMAL column.
     * Also handles float casting now that the `double` cast is removed.
     */
    protected function loadFactor(): Attribute
    {
        return Attribute::make(
            get: static fn (mixed $value): ?float => $value === null ? null : (float) $value,
            set: static fn (mixed $value): ?float => blank($value) ? null : (float) $value,
        );
    }

    /**
     * Canonicalize `load_factor_variance` — convert blank strings to null
     * so MySQL strict mode doesn't reject them for the DECIMAL column.
     * Also handles float casting now that the `double` cast is removed.
     */
    protected function loadFactorVariance(): Attribute
    {
        return Attribute::make(
            get: static fn (mixed $value): ?float => $value === null ? null : (float) $value,
            set: static fn (mixed $value): ?float => blank($value) ? null : (float) $value,
        );
    }

    /**
     * Collapse null / '' / 0 / '0' to canonical NULL for route-key fields.
     *
     * Used by `routeCode()` and `routeLeg()` mutators above. The strict-equal
     * `in_array(..., strict: true)` matters: it distinguishes `0` (int zero,
     * the legacy "leg zero or empty" sentinel) from `'0'` (string), both of
     * which we collapse, from a real string `'abc'` that we preserve.
     *
     * Backed enums (e.g. `PirepPhase::DIVERTED` set on `route_code` by the
     * diversion handler) are coerced via their backing `->value`. Pure unit
     * enums fall back to their `->name`. This keeps legacy callers working
     * without forcing them to pre-stringify enum values.
     */
    private static function canonicalizeRoutePart(mixed $value): ?string
    {
        if (in_array($value, [null, '', 0, '0'], true)) {
            return null;
        }

        if ($value instanceof BackedEnum) {
            $string = (string) $value->value;
        } elseif ($value instanceof UnitEnum) {
            $string = $value->name;
        } elseif (is_scalar($value) || $value instanceof Stringable) {
            $string = (string) $value;
        } else {
            // Non-stringable object — defer to PHP's cast and let it raise.
            // Callers passing arbitrary objects into route_code/route_leg are
            // out of contract and should fail loudly rather than silently NULL.
            $string = (string) $value;
        }

        // Re-check after coercion: an enum whose value is '' or '0' (unlikely
        // but possible) collapses to NULL same as a literal '' input.
        return ($string === '' || $string === '0') ? null : $string;
    }

    public function on_day(int $day): bool
    {
        return ($this->days & $day) === $day;
    }

    /**
     * Return a custom field value
     */
    public function field(string $field_name): string
    {
        $field = $this->field_values->where('name', $field_name)->first();
        if ($field) {
            return $field['value'];
        }

        return '';
    }

    /**
     * Set the days parameter. If an array is passed, it's
     * AND'd together to create the mask value
     */
    public function days(): Attribute
    {
        return Attribute::make(
            set: function (array|int|string|null $value): int|string|null {
                if (\is_array($value)) {
                    return Days::getDaysMask($value);
                }

                return $value;
            }
        );
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly($this->fillable)
            ->logExcept(['visible'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            // Bypass custom casts to log only internal DB changes (internal unit)
            ->useAttributeRawValues([
                'distance',
            ]);
    }

    /*
     * Relationships
     */
    public function airline(): BelongsTo
    {
        return $this->belongsTo(Airline::class, 'airline_id');
    }

    public function dpt_airport(): BelongsTo
    {
        return $this->belongsTo(Airport::class)->withTrashed();
    }

    public function arr_airport(): BelongsTo
    {
        return $this->belongsTo(Airport::class)->withTrashed();
    }

    public function alt_airport(): BelongsTo
    {
        return $this->belongsTo(Airport::class)->withTrashed();
    }

    public function fares(): BelongsToMany
    {
        return $this->belongsToMany(Fare::class, 'flight_fare')->withPivot('price', 'cost', 'capacity');
    }

    public function field_values(): HasMany
    {
        return $this->hasMany(FlightFieldValue::class, 'flight_id', 'id');
    }

    public function bids(): HasMany
    {
        return $this->hasMany(Bid::class, 'flight_id');
    }

    public function simbrief(): BelongsTo
    {
        return $this->belongsTo(SimBrief::class, 'id', 'flight_id');
    }

    /**
     * Subfleets on this flight's list, without those of its groups.
     *
     * @return BelongsToMany<Subfleet, $this>
     */
    public function subfleets(): BelongsToMany
    {
        return $this->onlyItsOwnPairs(
            $this->belongsToMany(Subfleet::class, 'fleet_assignments', 'flight_id', 'subfleet_id')
        );
    }

    /**
     * Individual aircraft on this flight's list, without those of its subfleets.
     *
     * @return BelongsToMany<Aircraft, $this>
     */
    public function assignedAircraft(): BelongsToMany
    {
        return $this->onlyItsOwnPairs(
            $this->belongsToMany(Aircraft::class, 'fleet_assignments', 'flight_id', 'aircraft_id')
        );
    }

    /**
     * Groups on this flight's list.
     *
     * @return BelongsToMany<FleetGroup, $this>
     */
    public function fleetGroups(): BelongsToMany
    {
        return $this->onlyItsOwnPairs(
            $this->belongsToMany(FleetGroup::class, 'fleet_assignments', 'flight_id', 'group_id')
        );
    }

    /**
     * Every entry on this flight's list, whatever its kind.
     *
     * @return HasMany<FleetAssignment, $this>
     */
    public function fleetAssignments(): HasMany
    {
        return $this->hasMany(FleetAssignment::class, 'flight_id');
    }

    /**
     * Resolve the subfleets shown for this flight given a user.
     *
     * Ordering rule: eligibility first, access second. Which rung applies is
     * decided by configuration alone, before any user filtering:
     *
     *   1. the flight's own subfleets, if it has any LIVE ones;
     *   2. otherwise its bundle's subfleets, if any are LIVE;
     *   3. otherwise the fallback — airline subfleets when
     *      `operations.only_company_aircraft` is on, all subfleets otherwise.
     *
     * The rungs replace, they do not union: a flight with its own pins ignores
     * its bundle entirely. The winning rung is then narrowed by access, and a
     * rung narrowed to nothing stays empty — it does not drop to a lower rung.
     * Filtering by access first would let a restricted flight fall through and
     * offer the user the entire fleet they can fly.
     *
     * The bundle's `enabled` and `deleted_at` are deliberately NOT consulted.
     * Eligibility is configuration, not publication, and publication is mostly
     * handled upstream by `flights.visible`. That upstream is not airtight —
     * RecomputeBundleVisibility is queued, nothing observes a flight moving
     * between bundles, and mass updates bypass observers — so a flight can be
     * visible while its bundle is disabled. In that window this choice still
     * shows the bundle's configured subfleets, which is a narrowing; consulting
     * the bundle's state instead would WIDEN those flights to the whole fleet,
     * which is the dangerous direction. Assignments must also survive for
     * restore, and rung 1 likewise ignores the flight's own enabled state.
     *
     * User access constraints (rank / type rating) are applied throughout.
     * Use this in single-flight controllers; list endpoints use the
     * `withAccessibleSubfleets` scope which skips the fallback.
     *
     * @param  array<array-key, string|Closure> $with relations to eager load, as for `with()`
     * @return Collection<int, Subfleet>
     *
     * @throws LogicException when the model was hydrated without `bundle_id`
     */
    public function accessibleSubfleetsFor(User $user, array $with = []): Collection
    {
        $configured = $this->configuredSubfleets($with);
        if ($configured->isEmpty()) {
            return $configured;
        }

        $allowedIds = Subfleet::query()
            ->allowedFor($user)
            ->whereKey($configured->modelKeys())
            ->pluck('id')
            ->all();

        return $configured
            ->whereIn('id', $allowedIds)
            ->values();
    }

    /**
     * Resolve the flight's configured subfleet rung without applying a pilot's
     * aircraft qualification policy. Dispatch uses this to retain disabled
     * zero-result subfleets while the picker evaluates eligibility separately.
     *
     * @param  array<array-key, string|Closure> $with relations to eager load, as for `with()`
     * @return Collection<int, Subfleet>
     */
    public function configuredSubfleets(array $with = []): Collection
    {
        // A partially-hydrated model (Flight::select('id')->first()) leaves
        // bundle_id null, which makes rung 2 vacuously false and silently
        // WIDENS the result to the whole fleet. Fail loudly instead.
        if (!array_key_exists('bundle_id', $this->attributes)) {
            throw new LogicException(
                'accessibleSubfleetsFor() requires bundle_id; this Flight was hydrated without it.'
            );
        }

        // "Live" means the referenced subfleet is not soft-deleted. The join
        // onto `subfleets` is what enforces it, and it matters: soft-deleting a
        // subfleet leaves its pivot rows in place (nothing detaches them — see
        // SubfleetObserver) while the outer SoftDeletes scope hides it from the
        // result. Counting those dead rows as configuration would suppress the
        // rung below and leave the flight resolving to nothing for every pilot.
        //
        // Flights, bundles and groups share the table and leave each other's
        // owner column null, and `where()` turns a null value into `is null`.
        // The whereNotNull() keeps a flight without a bundle, or one not saved
        // yet, from matching every row of the other kinds.
        $hasLivePins = function (QueryBuilder $sub): void {
            $sub->select(DB::raw(1))
                ->from('fleet_assignments')
                ->join('subfleets as pinned_subfleets', 'pinned_subfleets.id', '=', 'fleet_assignments.subfleet_id')
                ->whereNull('pinned_subfleets.deleted_at')
                ->whereNotNull('fleet_assignments.flight_id')
                ->where('fleet_assignments.flight_id', $this->id);
        };

        $hasLiveBundleDefaults = function (QueryBuilder $sub): void {
            $sub->select(DB::raw(1))
                ->from('fleet_assignments')
                ->join('subfleets as bundled_subfleets', 'bundled_subfleets.id', '=', 'fleet_assignments.subfleet_id')
                ->whereNull('bundled_subfleets.deleted_at')
                ->whereNotNull('fleet_assignments.bundle_id')
                ->where('fleet_assignments.bundle_id', $this->bundle_id);
        };

        // Nested rather than three flat OR branches so each "is this rung
        // configured?" gate is written — and planned — exactly once, and so the
        // shape mirrors the cascade it implements.
        return Subfleet::query()
            ->with($with)
            ->where(function (Builder $query) use ($hasLivePins, $hasLiveBundleDefaults): void {
                // Rung 1 — this flight's own pins. No liveness join needed here:
                // the correlation to `subfleets.id` already rides the outer
                // SoftDeletes scope. That holds because this method builds the
                // query itself; copying this closure somewhere that uses
                // withTrashed() would need the join back.
                $query->whereExists(function (QueryBuilder $sub): void {
                    $sub->select(DB::raw(1))
                        ->from('fleet_assignments')
                        ->whereColumn('fleet_assignments.subfleet_id', 'subfleets.id')
                        ->whereNotNull('fleet_assignments.flight_id')
                        ->where('fleet_assignments.flight_id', $this->id);
                });

                $query->orWhere(function (Builder $unpinned) use ($hasLivePins, $hasLiveBundleDefaults): void {
                    $unpinned->whereNotExists($hasLivePins)
                        ->where(function (Builder $inner) use ($hasLiveBundleDefaults): void {
                            // Rung 2 — the bundle's defaults.
                            $inner->whereExists(function (QueryBuilder $sub): void {
                                $sub->select(DB::raw(1))
                                    ->from('fleet_assignments')
                                    ->whereColumn('fleet_assignments.subfleet_id', 'subfleets.id')
                                    ->whereNotNull('fleet_assignments.bundle_id')
                                    ->where('fleet_assignments.bundle_id', $this->bundle_id);
                            });

                            // Rung 3 — fallback, when the bundle configures
                            // nothing live either.
                            $inner->orWhere(function (Builder $fallback) use ($hasLiveBundleDefaults): void {
                                $fallback->whereNotExists($hasLiveBundleDefaults);

                                if (setting('operations.only_company_aircraft', false)) {
                                    $fallback->where('subfleets.airline_id', $this->airline_id);
                                }
                            });
                        });
                });
            })
            ->get();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function bundle(): BelongsTo
    {
        return $this->belongsTo(FlightBundle::class, 'bundle_id');
    }

    public function owner(): MorphTo
    {
        return $this->morphTo('owner', 'owner_type', 'owner_id');
    }

    /*
     * Query scopes
     */
    /**
     * Backwards-compatible alias for the renamed scope. Equivalent to
     * `Flight::visible()`. Kept indefinitely for module compatibility.
     *
     * @param  Builder<Flight> $query
     * @return Builder<Flight>
     */
    #[Scope]
    protected function active(Builder $query): Builder
    {
        return $query->visible();
    }

    /**
     * Pilot-facing visibility scope. The `visible` column is cron-managed combined state:
     * computed nightly by `App\Cron\Nightly\SetVisibleFlights` (and via a queued
     * `RecomputeBundleVisibility` job dispatched by `BundleObserver` on bundle
     * save/restore) as `flight.enabled AND bundle.enabled AND
     * in_effective_window`. Admin code SHALL NOT write to `flights.visible` directly;
     * toggle `flights.enabled` instead. The `days` mask is applied on read.
     *
     * @param  Builder<Flight> $query
     * @return Builder<Flight>
     */
    #[Scope]
    protected function visible(Builder $query): Builder
    {
        return $query->where('visible', true)->scheduledToday();
    }

    /**
     * `visible()` for acting on a flight: a pilot's own bid keeps it reachable
     * outside its days, so it can still be briefed, flown or removed.
     *
     * @param  Builder<Flight> $query
     * @return Builder<Flight>
     */
    #[Scope]
    protected function visibleTo(Builder $query, User $user): Builder
    {
        return $query->where('visible', true)->scheduledToday($user);
    }

    /**
     * Flights whose `days` mask includes today (UTC). No mask means every day.
     * Addon-owned flights are never filtered, as in 7.x. Flights `$bidHolder`
     * has bid on stay in on any day.
     *
     * @param  Builder<Flight> $query
     * @return Builder<Flight>
     */
    #[Scope]
    protected function scheduledToday(Builder $query, ?User $bidHolder = null): Builder
    {
        if (!setting('operations.hide_flights_outside_days')) {
            return $query;
        }

        $today = Days::$isoDayMap[Carbon::now('UTC')->dayOfWeekIso];

        return $query->where(fn (Builder $q) => $q
            ->whereNull('days')
            ->orWhere('days', 0)
            ->orWhereRaw('(days & ?) > 0', [$today])
            ->orWhereNotNull('owner_type')
            ->when($bidHolder, fn (Builder $q) => $q->orWhereIn('id', Bid::query()->where('user_id', $bidHolder->id)->select('flight_id'))));
    }

    #[Scope]
    protected function forAirline(Builder $query, int $airlineId): Builder
    {
        return $query->where('airline_id', $airlineId);
    }

    /**
     * Match the departure airport id exactly.
     *
     * No case folding here on purpose. An airport id happens to be an ICAO
     * code today, so these two columns hold uppercase values, but the id is
     * moving to a generated nanoid -- which is case-sensitive and carries
     * digits, `-` and `_`. Upper-casing an id is only ever right while the id
     * is a code, so the caller that accepts an ICAO normalises it instead
     * (see FlightSearchQuery::applyAirportFilters()).
     */
    #[Scope]
    protected function fromAirport(Builder $query, string $airportId): Builder
    {
        return $query->where('dpt_airport_id', $airportId);
    }

    /**
     * Match the arrival airport id exactly. See fromAirport() above.
     */
    #[Scope]
    protected function toAirport(Builder $query, string $airportId): Builder
    {
        return $query->where('arr_airport_id', $airportId);
    }

    #[Scope]
    protected function withFlightType(Builder $query, string $type): Builder
    {
        return $query->where('flight_type', $type);
    }

    #[Scope]
    protected function distanceAtLeast(Builder $query, int $distance): Builder
    {
        return $query->where('distance', '>=', $distance);
    }

    #[Scope]
    protected function distanceAtMost(Builder $query, int $distance): Builder
    {
        return $query->where('distance', '<=', $distance);
    }

    #[Scope]
    protected function flightTimeAtLeast(Builder $query, int $minutes): Builder
    {
        return $query->where('flight_time', '>=', $minutes);
    }

    #[Scope]
    protected function flightTimeAtMost(Builder $query, int $minutes): Builder
    {
        return $query->where('flight_time', '<=', $minutes);
    }

    #[Scope]
    protected function withSubfleet(Builder $query, int $subfleetId): Builder
    {
        return $query->whereHas(
            'subfleets',
            fn (Builder $sq) => $sq->where('subfleets.id', $subfleetId)
        );
    }

    /**
     * Filter to flights whose subfleets are part of the given type rating.
     */
    #[Scope]
    protected function forTypeRating(Builder $query, int $typeRatingId): Builder
    {
        $subfleetIds = Typerating::with('subfleets')
            ->where('id', $typeRatingId)
            ->first()
            ?->subfleets
            ->pluck('id')
            ->all() ?? [];

        return $query->whereHas(
            'subfleets',
            fn (Builder $sq) => $sq->whereIn('subfleets.id', $subfleetIds)
        );
    }

    /**
     * Filter to flights flown by aircraft of a given ICAO type code.
     */
    #[Scope]
    protected function withIcaoType(Builder $query, string $icao): Builder
    {
        $subfleetIds = Aircraft::where('icao', strtoupper(trim($icao)))
            ->groupBy('subfleet_id')
            ->pluck('subfleet_id')
            ->all();

        return $query->whereHas(
            'subfleets',
            fn (Builder $sq) => $sq->whereIn('subfleets.id', $subfleetIds)
        );
    }

    /**
     * List-view counterpart to `accessibleSubfleetsFor`: resolve every flight's
     * subfleets in a constant number of queries and leave the answer on
     * `$flight->subfleets`, so consumers keep reading the relation they always
     * read.
     *
     * Implements rungs 1 and 2 only — the flight's own live pins, else its
     * bundle's defaults. Rung 3, the fallback to the airline's or the entire
     * fleet, is deliberately omitted: it is unbounded, and a list page would
     * materialise it once per flight. A flight that reaches rung 3 shows nothing
     * here and resolves properly on its own page.
     *
     * Rung 2 is also capped, at `phpvms.subfleets.inherited_list_limit` per
     * bundle, ordered by id so the same N come back every request. The inherited
     * set here can therefore be a subset of what `accessibleSubfleetsFor`
     * returns for the same flight. A list row is a summary; the flight page is
     * the authority. A bundle the cap actually trims logs one debug line per
     * request — the trimmed rows are the highest ids, so what disappears is
     * whatever an admin most recently added.
     *
     * Which rung applies is decided by configuration BEFORE access filtering.
     * The has-pins probe deliberately skips `allowedFor`, so a flight whose pins
     * the user cannot fly resolves to nothing rather than sliding onto its
     * bundle and offering aircraft the flight never listed.
     *
     * No flight context is passed to the aircraft scope here — airport
     * restriction is a per-flight concern handled by single-flight callers via
     * `Aircraft::allowedFor($user, $flight)`. Rank, type-rating, and bid-block
     * constraints still apply.
     *
     * `fares` is eager-loaded because callers commonly run the result through
     * `FareService::getReconciledFaresForFlight()`, which reads
     * `$subfleet->fares`. Without that load, lazy-loading kicks in and trips
     * `preventLazyLoading()` in non-prod environments.
     */
    #[Scope]
    protected function withAccessibleSubfleets(Builder $query, User $user): Builder
    {
        $nested = [
            'aircraft' => fn (Relation $aq) => $aq->allowedFor($user),
            'aircraft.bid',
            'fares',
        ];

        // `limit(0)` on the eager load below compiles to `row_num <= 0` and
        // matches nothing, so an unusable setting would switch rung 2 off
        // site-wide instead of falling back. A config cache built before this
        // release has no key at all and `PHPVMS_INHERITED_SUBFLEET_LIMIT=` in
        // .env reads back as '' — both cast to 0, as does a literal 0. Hence
        // the named default, and the floor for a negative.
        $inheritedLimit = max(1, (int) config('phpvms.subfleets.inherited_list_limit', 25) ?: 25);

        // Whether the caller already asked for the bundle. The eager load
        // added below is this scope's own working state and gets dropped
        // again afterQuery, but only when the caller was not relying on it.
        $callerLoadsBundle = array_key_exists('bundle', $query->getEagerLoads());

        return $query
            // Liveness rides the relation's own SoftDeletes scope: a pin left
            // dangling by a soft-deleted subfleet (nothing detaches the pivot —
            // see SubfleetObserver) is not configuration and must not suppress
            // the rung below.
            ->withExists('subfleets as has_live_pins')
            ->with([
                // Publication state is not eligibility, matching
                // accessibleSubfleetsFor. Without withTrashed a soft-deleted
                // bundle would resolve to null here and quietly strip its
                // flights of the subfleets they are still configured with.
                //
                // The count is a correlated subselect on the same bundle query
                // — no extra round trip — and is the only way to tell a bundle
                // that fits under the cap from one the cap silently trimmed,
                // since the capped load below can only ever hand back
                // `$inheritedLimit` rows. It carries the same `allowedFor`
                // constraint, so it counts what the pilot could have seen, not
                // what the bundle holds.
                'bundle' => fn (Relation $bq) => $bq->withTrashed()
                    ->withCount(['subfleets' => fn (Builder $cq) => $cq->allowedFor($user)]),
                'bundle.subfleets' => fn (Relation $sq) => $sq->allowedFor($user)
                    ->with($nested)
                    ->orderBy('subfleets.id')
                    ->limit($inheritedLimit),
                'subfleets' => fn (Relation $sq) => $sq->allowedFor($user)->with($nested),
            ])
            ->afterQuery(function (SupportCollection $results) use ($callerLoadsBundle, $inheritedLimit): SupportCollection {
                // One hydrated Bundle backs every flight pointing at it, so a
                // page of 100 flights on one over-capped bundle has to report
                // that bundle once, not 100 times.
                $seenBundles = [];

                foreach ($results as $flight) {
                    // afterQuery also fires for pluck(), whose collection holds
                    // scalars rather than models. The probe check keeps this
                    // idempotent: a builder the scope was applied to twice runs
                    // this twice, and a second pass reading an already-consumed
                    // probe would take every pinned flight for an inheriting one
                    // and blank it.
                    if (!$flight instanceof self) {
                        continue;
                    }

                    if (!array_key_exists('has_live_pins', $flight->getAttributes())) {
                        continue;
                    }

                    $inherits = !$flight->getAttribute('has_live_pins');
                    $bundle = $flight->relationLoaded('bundle') ? $flight->getRelation('bundle') : null;

                    // The probe is always this scope's own working state, and
                    // so is the bundle unless the caller eager-loaded it
                    // first. FlightResource leans on parent::toArray, which
                    // serialises every loaded attribute and relation, so
                    // leaving them on would change the API response shape.
                    // Unsetting a bundle the caller asked for is worse: with
                    // preventLazyLoading() on, their next read of it throws.
                    unset($flight['has_live_pins']);

                    if (!$callerLoadsBundle) {
                        $flight->unsetRelation('bundle');
                    }

                    // The count rides the same bundle row and is this scope's
                    // own working state, so it is stripped for the same reason
                    // the probe is: a bundle the caller eager-loaded would
                    // otherwise serialise it. Stripping it also makes a second
                    // application of this scope read 0 and stay quiet, so the
                    // once-per-bundle guarantee survives a doubled scope.
                    if ($bundle !== null && !array_key_exists($bundle->getKey(), $seenBundles)) {
                        $seenBundles[$bundle->getKey()] = true;

                        $accessible = (int) $bundle->getAttribute('subfleets_count');
                        unset($bundle['subfleets_count']);

                        // The trimmed rows are the highest ids — the subfleet
                        // an admin just added and is now hunting for. Silence
                        // makes that look like a permissions bug.
                        if ($accessible > $inheritedLimit) {
                            Log::debug(
                                'Flight list: bundle '.$bundle->getKey().' has '.$accessible
                                .' accessible subfleets, showing the first '.$inheritedLimit
                                .' (phpvms.subfleets.inherited_list_limit)'
                            );
                        }
                    }

                    if (!$inherits) {
                        continue;
                    }

                    // Every flight in a bundle shares one hydrated Bundle, so
                    // handing them its Subfleet and Fare instances verbatim
                    // would let FareService::getReconciledFaresForFlight() —
                    // which replaces `$subfleet->fares` and mutates the Fare
                    // models in place — reconcile one flight's overrides into
                    // its neighbours on the same page.
                    $pivots = $flight->subfleets();

                    $flight->setRelation('subfleets', $bundle?->subfleets->map(function (Subfleet $subfleet) use ($flight, $pivots): Subfleet {
                        $copy = clone $subfleet;
                        $copy->setRelation('fares', $subfleet->fares->map(fn (Fare $fare): Fare => clone $fare));

                        // These arrive carrying the pivot of the bundle's row,
                        // which SubfleetResource would serialise — publishing
                        // bundle ids and dropping the `flight_id` every subfleet
                        // row on this endpoint has always had. Restate it as the
                        // pivot the relation being populated describes. No such
                        // row exists in `fleet_assignments`; the pairing does, and
                        // that is what a pivot on `$flight->subfleets` means.
                        $copy->setRelation('pivot', $pivots->newExistingPivot([
                            'flight_id'   => $flight->getKey(),
                            'subfleet_id' => $subfleet->getKey(),
                        ]));

                        return $copy;
                    }) ?? new Collection());
                }

                return $results;
            });
    }
}
