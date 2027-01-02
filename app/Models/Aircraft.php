<?php

namespace App\Models;

use App\Casts\FuelCast;
use App\Casts\MassCast;
use App\Contracts\Model;
use App\Enums\AircraftState;
use App\Enums\AircraftStatus;
use App\Features\AircraftHolds\Contracts\HoldsAircraft;
use App\Observers\AircraftObserver;
use App\Support\SubfleetAccessPolicy;
use App\Traits\ExpensableTrait;
use App\Traits\FilesTrait;
use App\Traits\HasFleetAssignments;
use Carbon\Carbon;
use Database\Factories\AircraftFactory;
use Deprecated;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model as EloquentModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Kyslik\ColumnSortable\Sortable;
use Override;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;
use Znck\Eloquent\Relations\BelongsToThrough as ZnckBelongsToThrough;
use Znck\Eloquent\Traits\BelongsToThrough;

/**
 * @property int                             $id
 * @property int                             $subfleet_id
 * @property string|null                     $icao
 * @property string|null                     $iata
 * @property string|null                     $airport_id
 * @property string|null                     $hub_id
 * @property string|null                     $landing_time
 * @property string                          $name
 * @property string|null                     $registration
 * @property string|null                     $fin
 * @property string|null                     $hex_code
 * @property string|null                     $selcal
 * @property mixed|null                      $dow
 * @property mixed|null                      $mtow
 * @property mixed|null                      $mlw
 * @property mixed|null                      $zfw
 * @property string|null                     $simbrief_type
 * @property mixed|null                      $fuel_onboard
 * @property float|null                      $flight_time
 * @property AircraftStatus                  $status
 * @property AircraftState                   $state
 * @property string|null                     $held_by_type
 * @property string|null                     $held_by_id
 * @property int|null                        $held_for_user_id
 * @property \Illuminate\Support\Carbon|null $held_until
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property \Illuminate\Support\Carbon|null $deleted_at
 * @property-read bool $active
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 * @property-read Airport|null $airport
 * @property-read Bid|null $bid
 * @property-read Collection<int, Expense> $expenses
 * @property-read int|null $expenses_count
 * @property-read Collection<int, File> $files
 * @property-read int|null $files_count
 * @property-read Collection<int, FleetGroup> $fleetGroups
 * @property-read int|null $fleet_groups_count
 * @property-read EloquentModel|null $heldBy
 * @property-read User|null $heldFor
 * @property-read Airport|null $home
 * @property-read Airport|null $hub
 * @property-read string $ident
 * @property-read Collection<int, Pirep> $pireps
 * @property-read int|null $pireps_count
 * @property-read SimBriefAircraft|null $sbaircraft
 * @property-read Collection<int, SimBriefAirframe> $sbairframes
 * @property-read int|null $sbairframes_count
 * @property-read Collection<int, SimBrief> $simbriefs
 * @property-read int|null $simbriefs_count
 * @property-read Subfleet|null $subfleet
 * @property-read Airline|null $airline
 *
 * @method static AircraftFactory          factory($count = null, $state = [])
 * @method static Builder<static>|Aircraft newModelQuery()
 * @method static Builder<static>|Aircraft newQuery()
 * @method static Builder<static>|Aircraft onlyTrashed()
 * @method static Builder<static>|Aircraft query()
 * @method static Builder<static>|Aircraft sortable($defaultParameters = null)
 * @method static Builder<static>|Aircraft whereAirportId($value)
 * @method static Builder<static>|Aircraft whereCreatedAt($value)
 * @method static Builder<static>|Aircraft whereDeletedAt($value)
 * @method static Builder<static>|Aircraft whereDow($value)
 * @method static Builder<static>|Aircraft whereFin($value)
 * @method static Builder<static>|Aircraft whereFlightTime($value)
 * @method static Builder<static>|Aircraft whereFuelOnboard($value)
 * @method static Builder<static>|Aircraft whereHexCode($value)
 * @method static Builder<static>|Aircraft whereHubId($value)
 * @method static Builder<static>|Aircraft whereIata($value)
 * @method static Builder<static>|Aircraft whereIcao($value)
 * @method static Builder<static>|Aircraft whereId($value)
 * @method static Builder<static>|Aircraft whereLandingTime($value)
 * @method static Builder<static>|Aircraft whereMlw($value)
 * @method static Builder<static>|Aircraft whereMtow($value)
 * @method static Builder<static>|Aircraft whereName($value)
 * @method static Builder<static>|Aircraft whereRegistration($value)
 * @method static Builder<static>|Aircraft whereSelcal($value)
 * @method static Builder<static>|Aircraft whereSimbriefType($value)
 * @method static Builder<static>|Aircraft whereState($value)
 * @method static Builder<static>|Aircraft whereStatus($value)
 * @method static Builder<static>|Aircraft whereSubfleetId($value)
 * @method static Builder<static>|Aircraft whereUpdatedAt($value)
 * @method static Builder<static>|Aircraft whereZfw($value)
 * @method static Builder<static>|Aircraft withTrashed(bool $withTrashed = true)
 * @method static Builder<static>|Aircraft withoutTrashed()
 *
 * @mixin \Eloquent
 */
#[ObservedBy(AircraftObserver::class)]
class Aircraft extends Model
{
    use BelongsToThrough;
    use ExpensableTrait;
    use FilesTrait;

    /** @use HasFactory<AircraftFactory> */
    use HasFactory;

    use HasFleetAssignments;
    use LogsActivity;
    use SoftDeletes;
    use Sortable;

    public $table = 'aircraft';

    protected $fillable = [
        'subfleet_id',
        'airport_id',
        'hub_id',
        'iata',
        'icao',
        'name',
        'registration',
        'fin',
        'hex_code',
        'selcal',
        'landing_time',
        'flight_time',
        'dow',
        'mlw',
        'mtow',
        'zfw',
        'fuel_onboard',
        'status',
        'state',
        'simbrief_type',
    ];

    public array $sortable = [
        'subfleet_id',
        'airport_id',
        'hub_id',
        'iata',
        'icao',
        'name',
        'registration',
        'fin',
        'hex_code',
        'selcal',
        'landing_time',
        'flight_time',
        'dow',
        'mtow',
        'mlw',
        'zfw',
        'fuel_onboard',
        'status',
        'state',
        'simbrief_type',
    ];

    public function active(): Attribute
    {
        return Attribute::make(
            get: fn (mixed $_, array $attr): bool => $attr['status'] === AircraftStatus::ACTIVE->value
        );
    }

    public function icao(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value): string => strtoupper((string) $value)
        );
    }

    public function ident(): Attribute
    {
        return Attribute::make(
            get: fn (mixed $_, array $attrs): string => $attrs['registration'].' ('.$attrs['icao'].')'
        );
    }

    /**
     * Return the landing time
     */
    public function landingTime(): Attribute
    {
        return Attribute::make(
            get: function (mixed $_, array $attrs) {
                if (!array_key_exists('landing_time', $attrs)) {
                    return null;
                }

                if (filled($attrs['landing_time'])) {
                    return new Carbon($attrs['landing_time']);
                }

                return $attrs['landing_time'];
            }
        );
    }

    /**
     * The SimBrief type to plan with: the aircraft's own, else the subfleet's, else the ICAO.
     * Pass the subfleet when the relation cannot resolve it (soft-deleted).
     */
    public function airframeType(?Subfleet $subfleet = null): ?string
    {
        return $this->simbrief_type ?: ($subfleet ?? $this->subfleet)?->simbrief_type ?: $this->icao;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly($this->fillable)
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            // Bypass custom casts to log only internal DB changes (internal unit)
            ->useAttributeRawValues([
                'fuel_onboard',
                'dow',
                'mlw',
                'mtow',
                'zfw',
            ]);
    }

    /**
     * Relationships
     */
    public function airline(): ZnckBelongsToThrough
    {
        return $this->belongsToThrough(Airline::class, Subfleet::class);
    }

    public function airport(): BelongsTo
    {
        return $this->belongsTo(Airport::class, 'airport_id')->withTrashed();
    }

    public function bid(): BelongsTo
    {
        return $this->belongsTo(Bid::class, 'id', 'aircraft_id');
    }

    /**
     * The model holding this aircraft, if any.
     */
    public function heldBy(): MorphTo
    {
        return $this->morphTo('heldBy', 'held_by_type', 'held_by_id');
    }

    /**
     * The pilot the aircraft is held for.
     *
     * @return BelongsTo<User, $this>
     */
    public function heldFor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'held_for_user_id');
    }

    public function home(): BelongsTo
    {
        return $this->belongsTo(Airport::class, 'hub_id')->withTrashed();
    }

    /**
     * Use home()
     */
    #[Deprecated]
    public function hub(): BelongsTo
    {
        return $this->home();
    }

    public function pireps(): HasMany
    {
        return $this->hasMany(Pirep::class, 'aircraft_id');
    }

    public function simbriefs(): HasMany
    {
        return $this->hasMany(SimBrief::class, 'aircraft_id');
    }

    /**
     * Groups that contain this aircraft itself, not through its subfleet.
     *
     * @return BelongsToMany<FleetGroup, $this>
     */
    public function fleetGroups(): BelongsToMany
    {
        return $this->onlyItsOwnPairs(
            $this->belongsToMany(FleetGroup::class, 'fleet_assignments', 'aircraft_id', 'owner_group_id')
        );
    }

    public function subfleet(): BelongsTo
    {
        return $this->belongsTo(Subfleet::class, 'subfleet_id');
    }

    /**
     * Restrict to aircraft the given user is allowed to operate. Optionally
     * scope to a flight, which limits them to what it accepts, plus the booked
     * aircraft if given, and applies the departure-airport restriction.
     * See SubfleetAccessPolicy.
     */
    #[Scope]
    protected function allowedFor(Builder $query, User $user, ?Flight $flight = null, ?int $bookedId = null): Builder
    {
        return new SubfleetAccessPolicy($user, $flight)->applyToAircraft($query, $bookedId);
    }

    /**
     * Restrict to the airline's aircraft, the ones a FIN is unique among. Deleted aircraft
     * and those of deleted subfleets count, because they can be restored.
     */
    #[Scope]
    protected function inFleetOf(Builder $query, ?int $airlineId): Builder
    {
        return $query->withoutGlobalScope(SoftDeletingScope::class)
            ->whereIn('subfleet_id', Subfleet::withTrashed()->where('airline_id', $airlineId)->select('id'));
    }

    /**
     * Restrict to aircraft with a live hold: a holder and no expiry, or an expiry in the future.
     */
    #[Scope]
    protected function held(Builder $query): Builder
    {
        return $query->whereNotNull('held_by_type')
            ->where(function (Builder $query): void {
                $query->whereNull('held_until')
                    ->orWhere('held_until', '>', Carbon::now('UTC'));
            });
    }

    /**
     * Restrict to aircraft the user may take: not held, or held for them.
     * Adds no constraint while aircraft blocking is off.
     */
    #[Scope]
    protected function availableTo(Builder $query, User $user): Builder
    {
        if (!$this->isBlockingEnabled()) {
            return $query;
        }

        return $query->where(function (Builder $query) use ($user): void {
            $query->whereNull('held_by_type')
                ->orWhere(function (Builder $query): void {
                    $query->whereNotNull('held_until')->where('held_until', '<=', Carbon::now('UTC'));
                })
                ->orWhere('held_for_user_id', $user->id);
        });
    }

    /**
     * Whether a live hold is recorded, in memory. Same rule as the held() scope.
     */
    public function isHeld(): bool
    {
        if ($this->held_by_type === null) {
            return false;
        }

        return $this->held_until === null || $this->held_until->isFuture();
    }

    public function isAvailableTo(User $user): bool
    {
        if (!$this->isBlockingEnabled() || !$this->isHeld()) {
            return true;
        }

        return $this->held_for_user_id === $user->id;
    }

    public function isHeldBy(EloquentModel $holder): bool
    {
        return $this->isHeld()
            && $this->held_by_type === $holder->getMorphClass()
            && $this->held_by_id === (string) $holder->getKey();
    }

    /**
     * Describe the holder without resolving it, so a holder whose class is gone still gets a label.
     */
    public function holdLabel(): ?string
    {
        if (!$this->isHeld()) {
            return null;
        }

        $type = (string) $this->held_by_type;

        if (class_exists($type) && is_subclass_of($type, HoldsAircraft::class)) {
            $holder = $this->heldBy;

            if ($holder instanceof HoldsAircraft) {
                return $holder->aircraftHoldLabel();
            }
        }

        return class_basename($type).' #'.$this->held_by_id;
    }

    private function isBlockingEnabled(): bool
    {
        return (bool) setting('operations.block_aircraft', false);
    }

    public function sbaircraft(): HasOne
    {
        return $this->hasOne(SimBriefAircraft::class, 'icao', 'icao');
    }

    public function sbairframes(): HasMany
    {
        return $this->hasMany(SimBriefAirframe::class, 'icao', 'icao');
    }

    /**
     * The attributes that should be casted to native types.
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'flight_time'      => 'float',
            'held_for_user_id' => 'integer',
            'held_until'       => 'datetime',
            'fuel_onboard'     => FuelCast::class,
            'dow'              => MassCast::class,
            'mlw'              => MassCast::class,
            'mtow'             => MassCast::class,
            'state'            => AircraftState::class,
            'status'           => AircraftStatus::class,
            'subfleet_id'      => 'integer',
            'zfw'              => MassCast::class,
        ];
    }
}
