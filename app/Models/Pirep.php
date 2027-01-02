<?php

namespace App\Models;

use App\Casts\CarbonCast;
use App\Casts\DistanceCast;
use App\Casts\FuelCast;
use App\Contracts\Model;
use App\Enums\Ability;
use App\Enums\AcarsType;
use App\Enums\FlightType;
use App\Enums\PirepFieldSource;
use App\Enums\PirepPhase;
use App\Enums\PirepSource;
use App\Enums\PirepState;
use App\Enums\SimType;
use App\Events\PirepStateChange;
use App\Events\PirepStatusChange;
use App\Features\AircraftHolds\Contracts\HoldsAircraft;
use App\Filament\Resources\Pireps\PirepResource;
use App\Support\Units\Fuel;
use App\Traits\HasAirportCodes;
use App\Traits\HasNanoIds;
use Database\Factories\PirepFactory;
use Illuminate\Database\Eloquent\Attributes\WithoutIncrementing;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Notifications\DatabaseNotificationCollection;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Kleemans\AttributeEvents;
use Kyslik\ColumnSortable\Sortable;
use Override;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;
use Throwable;

/**
 * @property string      $id
 * @property int         $user_id
 * @property int         $airline_id
 * @property int|null    $aircraft_id
 * @property int|null    $event_id
 * @property string|null $flight_id
 * @property string|null $flight_number
 * @property string|null $route_code
 * @property string|null $route_leg
 * @property FlightType  $flight_type
 * @property string      $dpt_airport_id
 * @property string      $arr_airport_id
 * @property string|null $alt_airport_id
 * @property int|null    $level
 * @property mixed|null  $distance
 * @property mixed|null  $planned_distance
 * @property int|null    $flight_time
 * @property int|null    $planned_flight_time
 * @property float|null  $zfw
 * @property-read Fuel|null $block_fuel
 * @property-write mixed $block_fuel
 * @property-read Fuel|null $fuel_used
 * @property-write mixed $fuel_used
 * @property-read PirepArchive|null $metadata
 * @property float|null       $landing_rate
 * @property int|null         $score
 * @property string|null      $route
 * @property string|null      $notes
 * @property PirepSource|null $source
 * @property string|null      $source_name
 * @property PirepState       $state
 * @property bool             $needs_review
 * @property string|null      $review_reason
 * @property PirepPhase       $status
 * @property mixed|null       $submitted_at
 * @property Carbon|null      $scheduled_arrival_at
 * @property mixed|null       $block_off_time
 * @property mixed|null       $block_on_time
 * @property Carbon|null      $created_at
 * @property Carbon|null      $updated_at
 * @property Carbon|null      $deleted_at
 * @property-read Collection<int, Acars> $acars
 * @property-read int|null $acars_count
 * @property-read Collection<int, Acars> $acars_logs
 * @property-read int|null $acars_logs_count
 * @property-read Collection<int, Acars> $acars_route
 * @property-read int|null $acars_route_count
 * @property-read Collection<int, PirepEvent> $events
 * @property-read int|null $events_count
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 * @property-read Aircraft|null $aircraft
 * @property-read Airline|null $airline
 * @property-read Airport|null $alt_airport
 * @property-read Airport|null $arr_airport
 * @property-read bool $cancelled
 * @property-read Collection<int, PirepComment> $comments
 * @property-read int|null $comments_count
 * @property-read Airport|null $dpt_airport
 * @property-read Collection<int, PirepFare> $fares
 * @property-read int|null $fares_count
 * @property-read Collection<int, PirepFieldValue> $field_values
 * @property-read int|null $field_values_count
 * @property-read mixed $fields
 * @property-read Flight|null $flight
 * @property-read string $ident
 * @property-read DatabaseNotificationCollection<int, DatabaseNotification> $notifications
 * @property-read int|null $notifications_count
 * @property-read User|null $pilot
 * @property-read PirepPosition|null $position
 * @property-read float $progress_percent
 * @property-read bool $read_only
 * @property-read bool $fields_writable
 * @property-read SimBrief|null $simbrief
 * @property-read Collection<int, JournalTransaction> $transactions
 * @property-read int|null $transactions_count
 * @property-read User|null $user
 *
 * @method static PirepFactory          factory($count = null, $state = [])
 * @method static Builder<static>|Pirep onLiveMap()
 * @method static Builder<static>|Pirep newModelQuery()
 * @method static Builder<static>|Pirep newQuery()
 * @method static Builder<static>|Pirep onlyTrashed()
 * @method static Builder<static>|Pirep query()
 * @method static Builder<static>|Pirep sortable($defaultParameters = null)
 * @method static Builder<static>|Pirep whereAircraftId($value)
 * @method static Builder<static>|Pirep whereAirlineId($value)
 * @method static Builder<static>|Pirep whereAltAirportId($value)
 * @method static Builder<static>|Pirep whereArrAirportId($value)
 * @method static Builder<static>|Pirep whereBlockFuel($value)
 * @method static Builder<static>|Pirep whereBlockOffTime($value)
 * @method static Builder<static>|Pirep whereBlockOnTime($value)
 * @method static Builder<static>|Pirep whereCreatedAt($value)
 * @method static Builder<static>|Pirep whereDeletedAt($value)
 * @method static Builder<static>|Pirep whereDistance($value)
 * @method static Builder<static>|Pirep whereDptAirportId($value)
 * @method static Builder<static>|Pirep whereEventId($value)
 * @method static Builder<static>|Pirep whereFlightId($value)
 * @method static Builder<static>|Pirep whereFlightNumber($value)
 * @method static Builder<static>|Pirep whereFlightTime($value)
 * @method static Builder<static>|Pirep whereFlightType($value)
 * @method static Builder<static>|Pirep whereFuelUsed($value)
 * @method static Builder<static>|Pirep whereId($value)
 * @method static Builder<static>|Pirep whereLandingRate($value)
 * @method static Builder<static>|Pirep whereLevel($value)
 * @method static Builder<static>|Pirep whereNotes($value)
 * @method static Builder<static>|Pirep wherePlannedDistance($value)
 * @method static Builder<static>|Pirep wherePlannedFlightTime($value)
 * @method static Builder<static>|Pirep whereRoute($value)
 * @method static Builder<static>|Pirep whereRouteCode($value)
 * @method static Builder<static>|Pirep whereRouteLeg($value)
 * @method static Builder<static>|Pirep whereScore($value)
 * @method static Builder<static>|Pirep whereSource($value)
 * @method static Builder<static>|Pirep whereSourceName($value)
 * @method static Builder<static>|Pirep whereState($value)
 * @method static Builder<static>|Pirep whereStatus($value)
 * @method static Builder<static>|Pirep whereSubmittedAt($value)
 * @method static Builder<static>|Pirep whereUpdatedAt($value)
 * @method static Builder<static>|Pirep whereUserId($value)
 * @method static Builder<static>|Pirep whereZfw($value)
 * @method static Builder<static>|Pirep withTrashed(bool $withTrashed = true)
 * @method static Builder<static>|Pirep withoutTrashed()
 *
 * @mixin \Eloquent
 */
#[WithoutIncrementing]
class Pirep extends Model implements HoldsAircraft
{
    use AttributeEvents;
    use HasAirportCodes;

    /** @use HasFactory<PirepFactory> */
    use HasFactory;

    use HasNanoIds;
    use LogsActivity;
    use Notifiable;
    use SoftDeletes;
    use Sortable;

    /**
     * When a flight happened: its block-off, or failing that when the report
     * was created. Plenty of PIREPs carry no `block_off_time` — it is filled by
     * ACARS — and on `block_off_time` alone those would vanish from any
     * activity-based query.
     *
     * Distinct from `submitted_at`, which is when a report was *filed*: a
     * flight still in the air has never been filed and has no `submitted_at`,
     * so anything meant to include in-progress flights has to bucket on this.
     */
    public const string ACTIVITY_AT = 'COALESCE(block_off_time, created_at)';

    public $table = 'pireps';

    /** The form wants this */
    public int|float|string|null $hours = null;

    public int|float|string|null $minutes = null;

    protected $fillable = [
        'id',
        'user_id',
        'airline_id',
        'aircraft_id',
        'event_id',
        'flight_number',
        'route_code',
        'route_leg',
        'flight_id',
        'dpt_airport_id',
        'arr_airport_id',
        'alt_airport_id',
        'level',
        'distance',
        'planned_distance',
        'block_time',
        'flight_time',
        'planned_flight_time',
        'zfw',
        'block_fuel',
        'fuel_used',
        'landing_rate',
        'route',
        'notes',
        'score',
        'source',
        'source_name',
        'sim_type',
        'flight_type',
        'state',
        'status',
        'block_off_time',
        'block_on_time',
        'submitted_at',
        'created_at',
        'updated_at',
    ];

    /** Staff only: a pilot gets PIREPs through the API */
    protected $hidden = ['needs_review', 'review_reason'];

    public static array $rules = [
        'airline_id'     => 'required|exists:airlines,id',
        'aircraft_id'    => 'required|exists:aircraft,id',
        'event_id'       => 'nullable|numeric',
        'flight_number'  => 'required|integer|max_digits:4',
        'dpt_airport_id' => 'required',
        'arr_airport_id' => 'required',
        'block_fuel'     => 'nullable|numeric',
        'fuel_used'      => 'nullable|numeric',
        'level'          => 'nullable|numeric',
        'notes'          => 'nullable',
        'route'          => 'nullable',
    ];

    protected static function booted(): void
    {
        static::updating(function (self $pirep): void {
            if ($pirep->isDirty('scheduled_arrival_at')) {
                $pirep->scheduled_arrival_at = $pirep->getOriginal('scheduled_arrival_at');
            }
        });
    }

    public array $sortable = [
        'user_id',
        'airline_id',
        'aircraft_id',
        'event_id',
        'flight_number',
        'route_code',
        'route_leg',
        'flight_id',
        'dpt_airport_id',
        'arr_airport_id',
        'alt_airport_id',
        'distance',
        'flight_time',
        'fuel_used',
        'landing_rate',
        'score',
        'flight_type',
        'source',
        'state',
        'status',
        'submitted_at',
        'created_at',
    ];

    /**
     * Auto-dispatch events for lifecycle state changes
     */
    protected $dispatchesEvents = [
        'status:*' => PirepStatusChange::class,
        'state:*'  => PirepStateChange::class,
    ];

    /*
     * If a PIREP is in these states, then it can't be changed.
     */
    public static array $read_only_states = [
        PirepState::ACCEPTED,
        PirepState::REJECTED,
        PirepState::CANCELLED,
    ];

    /*
     * The ACARS API can only change a PIREP's custom fields in these states,
     * that is until the PIREP is filed. Values set at filing, by the client
     * or by server code, then stay as they are while the PIREP is reviewed.
     */
    public static array $fields_writable_states = [
        PirepState::IN_PROGRESS,
        PirepState::PAUSED,
        PirepState::DRAFT,
    ];

    /*
     * If a PIREP is in one of these states, it can't be cancelled
     */
    public static array $cancel_states = [
        PirepState::ACCEPTED,
        PirepState::REJECTED,
        PirepState::CANCELLED,
        PirepState::DELETED,
    ];

    /**
     * Create a new PIREP model from a given flight. Pre-populates the fields
     */
    public static function fromFlight(Flight $flight): self
    {
        return new self([
            'flight_id'      => $flight->id,
            'airline_id'     => $flight->airline_id,
            'event_id'       => $flight->event_id,
            'flight_number'  => $flight->flight_number,
            'route_code'     => $flight->route_code,
            'route_leg'      => $flight->route_leg,
            'dpt_airport_id' => $flight->dpt_airport_id,
            'arr_airport_id' => $flight->arr_airport_id,
            'route'          => $flight->route,
            'level'          => $flight->level,
        ]);
    }

    /**
     * Create a new PIREP from a SimBrief instance
     */
    public static function fromSimBrief(SimBrief $simbrief): self
    {
        return new self([
            'flight_id'      => $simbrief->flight->id,
            'airline_id'     => $simbrief->flight->airline_id,
            'event_id'       => $simbrief->flight->event_id,
            'flight_number'  => $simbrief->flight->flight_number,
            'route_code'     => $simbrief->flight->route_code,
            'route_leg'      => $simbrief->flight->route_leg,
            'dpt_airport_id' => $simbrief->flight->dpt_airport_id,
            'arr_airport_id' => $simbrief->flight->arr_airport_id,
            'route'          => $simbrief->ofp?->general->route,
            'level'          => $simbrief->ofp?->general->initial_altitude,
        ]);
    }

    /**
     * Get the flight ident, e.,g JBU1900/C.nn/L.yy
     */
    public function ident(): Attribute
    {
        return Attribute::make(get: function (mixed $value, array $attrs): string {
            $flight_id = optional($this->airline)->code;
            $flight_id .= $this->flight_number;

            if (filled($this->route_code)) {
                $flight_id .= '/C.'.$this->route_code;
            }

            if (filled($this->route_leg)) {
                $flight_id .= '/L.'.$this->route_leg;
            }

            return $flight_id;
        });
    }

    /**
     * Whether the ACARS API can still change the PIREP's custom fields
     */
    public function fieldsWritable(): Attribute
    {
        return Attribute::make(get: fn (mixed $_, array $attrs): bool => \in_array(
            $this->state,
            static::$fields_writable_states,
            true
        ));
    }

    /**
     * Return if this PIREP can be edited or not
     */
    public function readOnly(): Attribute
    {
        return Attribute::make(get: fn (mixed $_, array $attrs): bool => \in_array(
            $this->state,
            static::$read_only_states,
            true
        ));
    }

    /**
     * Return the flight progress in a percent.
     */
    public function progressPercent(): Attribute
    {
        return Attribute::make(get: function (mixed $_, array $attrs): float {
            $distance = $attrs['distance'];

            $upper_bound = $distance;
            if (!empty($attrs['planned_distance']) && $attrs['planned_distance'] > 0) {
                $upper_bound = $attrs['planned_distance'];
            }

            $upper_bound = empty($upper_bound) ? 1 : $upper_bound;
            $distance = empty($distance) ? $upper_bound : $distance;

            return round(($distance / $upper_bound) * 100);
        });
    }

    /** Set by loadFields(), so a list does not query once for each PIREP */
    protected ?Collection $loadedFields = null;

    /**
     * Get the pirep_fields and then the pirep_field_values and
     * merge them together. If a field value doesn't exist then add in a fake one
     */
    public function fields(): Attribute
    {
        return Attribute::make(get: fn (): Collection => $this->loadedFields ?? $this->mergeFields(
            PirepField::whereIn('pirep_source', [$this->source, PirepFieldSource::BOTH])->get(),
            PirepFieldValue::where('pirep_id', $this->id)->orderBy('created_at', 'asc')->get(),
        ));
    }

    /**
     * Load `fields` for a list of PIREPs in two queries
     *
     * @param Collection<int, Pirep> $pireps
     */
    public static function loadFields(Collection $pireps): void
    {
        $definitions = PirepField::all();
        $values = PirepFieldValue::whereIn('pirep_id', $pireps->modelKeys())->orderBy('created_at', 'asc')->get()->groupBy('pirep_id');

        foreach ($pireps as $pirep) {
            // By value: a PIREP's source and a field's source are different enums
            $sources = [$pirep->source?->value, PirepFieldSource::BOTH->value];

            $pirep->loadedFields = $pirep->mergeFields(
                $definitions->filter(fn (PirepField $field): bool => in_array($field->pirep_source?->value, $sources, true)),
                new Collection($values->get($pirep->id)?->all() ?? []),
            );
        }
    }

    /**
     * Add an empty value for each field that has none
     *
     * @param  Collection<int, PirepField>      $definitions
     * @param  Collection<int, PirepFieldValue> $field_values
     * @return Collection<int, PirepFieldValue>
     */
    private function mergeFields(Collection $definitions, Collection $field_values): Collection
    {
        foreach ($definitions as $field) {
            $has_value = $field_values->firstWhere('slug', $field->slug);
            if (!$has_value) {
                $field_values->push(
                    new PirepFieldValue([
                        'pirep_id' => $this->id,
                        'name'     => $field->name,
                        'slug'     => $field->slug,
                        'value'    => '',
                        'source'   => PirepFieldSource::MANUAL,
                    ])
                );
            }
        }

        return $field_values;
    }

    /**
     * Do some cleanup on the route
     */
    public function route(): Attribute
    {
        return Attribute::make(set: fn (?string $route): string => strtoupper(trim((string) $route)));
    }

    /**
     * Return if this is cancelled or not
     */
    public function cancelled(): Attribute
    {
        return Attribute::make(get: fn (mixed $_, array $attrs): bool => $this->state === PirepState::CANCELLED);
    }

    /**
     * Check if this PIREP is allowed to be updated
     */
    public function allowedUpdates(): bool
    {
        return !$this->read_only;
    }

    /**
     * Return a custom field value
     */
    public function field(string $field_name): string
    {
        $field = $this->fields->where('name', $field_name)->first();
        if ($field) {
            return $field['value'];
        }

        return '';
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly($this->fillable)
            ->logExcept(['created_at', 'updated_at'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            // Bypass custom casts to log only internal DB changes (internal unit)
            ->useAttributeRawValues([
                'distance',
                'planned_distance',
                'block_off_time',
                'block_on_time',
                'block_fuel',
                'fuel_used',
                'submitted_at',
            ]);
    }

    /**
     * Relationships
     */
    public function acars(): HasMany
    {
        return $this->hasMany(Acars::class, 'pirep_id')
            ->flightPath()
            ->orderedByCreatedAt()
            ->orderedBySimTime();
    }

    public function acars_logs(): HasMany
    {
        return $this->hasMany(Acars::class, 'pirep_id')
            ->ofType(AcarsType::LOG)
            ->orderedByCreatedAt('desc')
            ->orderedBySimTime();
    }

    public function acars_route(): HasMany
    {
        return $this->hasMany(Acars::class, 'pirep_id')
            ->ofType(AcarsType::ROUTE)
            ->orderedByOrder();
    }

    public function events(): HasMany
    {
        return $this->hasMany(PirepEvent::class, 'pirep_id')
            ->orderBy('created_at', 'asc');
    }

    public function aircraft(): BelongsTo
    {
        return $this->belongsTo(Aircraft::class, 'aircraft_id');
    }

    public function metadata(): HasOne
    {
        return $this->hasOne(PirepArchive::class, 'pirep_id');
    }

    public function airline(): BelongsTo
    {
        return $this->belongsTo(Airline::class, 'airline_id');
    }

    public function flight(): BelongsTo
    {
        return $this->belongsTo(Flight::class, 'flight_id');
    }

    public function arr_airport(): BelongsTo
    {
        return $this->belongsTo(Airport::class, 'arr_airport_id')->withTrashed()->withDefault(function (Airport $model): Airport {
            if (!empty($this->attributes['arr_airport_id'])) {
                $model->id = $this->attributes['arr_airport_id'];
                $model->icao = $this->attributes['arr_airport_id'];
                $model->name = $this->attributes['arr_airport_id'];
            }

            return $model;
        });
    }

    public function alt_airport(): BelongsTo
    {
        return $this->belongsTo(Airport::class, 'alt_airport_id')->withTrashed();
    }

    public function dpt_airport(): BelongsTo
    {
        return $this->belongsTo(Airport::class, 'dpt_airport_id')->withTrashed()->withDefault(function (Airport $model): Airport {
            if (!empty($this->attributes['dpt_airport_id'])) {
                $model->id = $this->attributes['dpt_airport_id'];
                $model->icao = $this->attributes['dpt_airport_id'];
                $model->name = $this->attributes['dpt_airport_id'];
            }

            return $model;
        });
    }

    public function comments(): HasMany
    {
        return $this->hasMany(PirepComment::class, 'pirep_id')->orderBy('created_at', 'desc');
    }

    /** Who may read and post this PIREP's staff comments, on the page and through the API */
    public function commentsReadableBy(?User $user): bool
    {
        return $user instanceof User
            && ($user->id === (int) $this->user_id || $user->can(Ability::Edit->permission('pirep')));
    }

    /** Without a login only accepted flights and flights in the air are public */
    public function visibleTo(?User $user): bool
    {
        return $user instanceof User
            || in_array($this->state, [PirepState::ACCEPTED, PirepState::IN_PROGRESS, PirepState::PAUSED], true);
    }

    /** The data only the pilot and staff may read */
    public function readableBy(?User $user): bool
    {
        return $user instanceof User
            && ($user->id === (int) $this->user_id || $user->can(Ability::View->permission('pirep')));
    }

    public function fares(): HasMany
    {
        return $this->hasMany(PirepFare::class, 'pirep_id');
    }

    public function field_values(): HasMany
    {
        return $this->hasMany(PirepFieldValue::class, 'pirep_id');
    }

    public function pilot(): BelongsTo
    {
        return $this->user();
    }

    /**
     * The flight's current position. Was a latest-of-many over `acars`; now a plain
     * one-to-one on `pirep_positions`.
     */
    public function position(): HasOne
    {
        return $this->hasOne(PirepPosition::class, 'pirep_id');
    }

    public function simbrief(): BelongsTo
    {
        return $this->belongsTo(SimBrief::class, 'id', 'pirep_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(JournalTransaction::class, 'ref_model_id')->where(
            'ref_model_type',
            self::class
        )->orderBy('credit', 'desc')->orderBy('debit', 'desc');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function aircraftHoldLabel(): string
    {
        $flight = filled($this->ident) ? $this->ident : 'pirep '.$this->id;
        $pilot = $this->user->ident ?? 'pilot '.$this->user_id;

        return __('aircraft.hold_label.pirep', ['flight' => $flight, 'pilot' => $pilot]);
    }

    /**
     * The admin view of the PIREP. Null when no panel can build the URL.
     */
    public function aircraftHoldUrl(): ?string
    {
        try {
            return PirepResource::getUrl('view', ['record' => $this]);
        } catch (Throwable) {
            return null;
        }
    }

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
            'user_id'              => 'integer',
            'airline_id'           => 'integer',
            'aircraft_id'          => 'integer',
            'event_id'             => 'integer',
            'level'                => 'integer',
            'distance'             => DistanceCast::class,
            'planned_distance'     => DistanceCast::class,
            'block_time'           => 'integer',
            'block_off_time'       => CarbonCast::class,
            'block_on_time'        => CarbonCast::class,
            'scheduled_arrival_at' => 'datetime',
            'flight_time'          => 'integer',
            'flight_type'          => FlightType::class,
            'planned_flight_time'  => 'integer',
            'zfw'                  => 'float',
            'block_fuel'           => FuelCast::class,
            'fuel_used'            => FuelCast::class,
            'landing_rate'         => 'float',
            'score'                => 'integer',
            'source'               => PirepSource::class,
            'sim_type'             => SimType::class,
            'state'                => PirepState::class,
            'status'               => PirepPhase::class,
            'submitted_at'         => CarbonCast::class,
            'needs_review'         => 'boolean',
        ];
    }

    /**
     * Scope: the flights on the live map. Membership is the join and nothing else -
     * eviction belongs to PirepPositionExpiration, not to a query that runs per poll.
     */
    public function scopeOnLiveMap(Builder $query): Builder
    {
        return $query
            // user.airline because User::ident reads it.
            ->with(['aircraft', 'airline', 'arr_airport', 'dpt_airport', 'position', 'user', 'user.airline'])
            ->join('pirep_positions', 'pirep_positions.pirep_id', '=', 'pireps.id')
            ->select('pireps.*')
            ->orderBy('pirep_positions.updated_at', 'desc');
    }
}
