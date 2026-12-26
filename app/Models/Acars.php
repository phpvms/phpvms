<?php

namespace App\Models;

use App\Casts\DistanceCast;
use App\Casts\FuelCast;
use App\Contracts\Model;
use App\Enums\AcarsType;
use App\Enums\NavaidType;
use App\Traits\HasNanoIds;
use Database\Factories\AcarsFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\WithoutIncrementing;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * @property string          $id
 * @property string          $pirep_id
 * @property AcarsType       $type
 * @property string|null     $phase        open vocabulary; see casts()
 * @property NavaidType|null $nav_type
 * @property int             $order
 * @property string|null     $name
 * @property string|null     $status
 * @property string|null     $log
 * @property float|null      $lat
 * @property float|null      $lon
 * @property mixed|null      $distance
 * @property int|null        $heading
 * @property float|null      $altitude_agl
 * @property float|null      $altitude_msl
 * @property float|null      $vs
 * @property int|null        $gs
 * @property int|null        $ias
 * @property int|null        $transponder
 * @property string|null     $autopilot
 * @property mixed|null      $fuel
 * @property float|null      $fuel_flow
 * @property string|null     $sim_time
 * @property Carbon|null     $created_at
 * @property Carbon|null     $updated_at
 * @property float           $altitude
 * @property-read Pirep|null $pirep
 *
 * @method static AcarsFactory          factory($count = null, $state = [])
 * @method static Builder<static>|Acars flightPath()
 * @method static Builder<static>|Acars forPirep(string $pirepId)
 * @method static Builder<static>|Acars newModelQuery()
 * @method static Builder<static>|Acars newQuery()
 * @method static Builder<static>|Acars ofType(AcarsType|int $type)
 * @method static Builder<static>|Acars orderedByCreatedAt(string $direction = 'asc')
 * @method static Builder<static>|Acars orderedByOrder(string $direction = 'asc')
 * @method static Builder<static>|Acars orderedBySimTime(string $direction = 'asc')
 * @method static Builder<static>|Acars query()
 * @method static Builder<static>|Acars whereAltitudeAgl($value)
 * @method static Builder<static>|Acars whereAltitudeMsl($value)
 * @method static Builder<static>|Acars whereAutopilot($value)
 * @method static Builder<static>|Acars whereCreatedAt($value)
 * @method static Builder<static>|Acars whereDistance($value)
 * @method static Builder<static>|Acars whereFuel($value)
 * @method static Builder<static>|Acars whereFuelFlow($value)
 * @method static Builder<static>|Acars whereGs($value)
 * @method static Builder<static>|Acars whereHeading($value)
 * @method static Builder<static>|Acars whereIas($value)
 * @method static Builder<static>|Acars whereId($value)
 * @method static Builder<static>|Acars whereLat($value)
 * @method static Builder<static>|Acars whereLog($value)
 * @method static Builder<static>|Acars whereLon($value)
 * @method static Builder<static>|Acars whereName($value)
 * @method static Builder<static>|Acars whereNavType($value)
 * @method static Builder<static>|Acars whereOrder($value)
 * @method static Builder<static>|Acars wherePhase($value)
 * @method static Builder<static>|Acars wherePirepId($value)
 * @method static Builder<static>|Acars whereSimTime($value)
 * @method static Builder<static>|Acars whereStatus($value)
 * @method static Builder<static>|Acars whereTransponder($value)
 * @method static Builder<static>|Acars whereType($value)
 * @method static Builder<static>|Acars whereUpdatedAt($value)
 * @method static Builder<static>|Acars whereVs($value)
 *
 * @mixin \Eloquent
 */
#[WithoutIncrementing]
class Acars extends Model
{
    /** @use HasFactory<AcarsFactory> */
    use HasFactory;

    use HasNanoIds;

    public $table = 'acars';

    public $fillable = [
        'id',
        'pirep_id',
        'type',
        // The flight phase this row was recorded in, a PirepPhase code.
        // `status` holds the same code for anything still reading the old
        // column.
        'phase',
        'nav_type',
        'order',
        'name',
        'status',
        'log',
        'lat',
        'lon',
        'distance',
        'heading',
        'heading_mag',
        'altitude',
        'altitude_agl',
        'altitude_msl',
        'vs',
        'gs',
        'ias',
        'transponder',
        'autopilot',
        // Cast but never fillable, so `create()` silently dropped it while the
        // query-builder update path wrote it — fuel went unrecorded on insert.
        'fuel',
        'fuel_flow',
        'pitch',
        'bank',
        'on_ground',
        'gear_up',
        'g_force',
        'throttle_pct',
        'eng_n1_avg_pct',
        'eng_n2_avg_pct',
        'flaps',
        'beacon_lights',
        'nav_lights',
        'strobe_lights',
        'landing_lights',
        'logo_lights',
        'taxi_lights',
        'wing_lights',
        'sim_time',
        'created_at',
        'updated_at',
    ];

    protected $appends = ['altitude'];

    #[Override]
    protected function casts(): array
    {
        return [
            'type' => AcarsType::class,
            // `phase` is deliberately NOT cast to PirepPhase, matching
            // PirepPosition. It is a per-sample reading passed through from the
            // ACARS client, whose `phase` is an open string vocabulary — a code
            // this phpVMS predates must store rather than throw on save.
            // `pireps.status` keeps its cast: that is a lifecycle column phpVMS
            // owns and sets itself.
            //
            // An enum cast cannot express this: it throws on an unrecognised
            // code, so a client reporting a phase newer than this release would
            // fail the whole telemetry write. The ACARS plugin also reads this
            // as `(string) $point->phase`, which fatals on an enum.
            'order'          => 'integer',
            'nav_type'       => NavaidType::class,
            'lat'            => 'float',
            'lon'            => 'float',
            'distance'       => DistanceCast::class,
            'heading'        => 'integer',
            'heading_mag'    => 'integer',
            'altitude_agl'   => 'float',
            'altitude_msl'   => 'float',
            'vs'             => 'float',
            'gs'             => 'integer',
            'ias'            => 'integer',
            'transponder'    => 'integer',
            'fuel'           => FuelCast::class,
            'fuel_flow'      => 'float',
            'pitch'          => 'float',
            'bank'           => 'float',
            'on_ground'      => 'boolean',
            'gear_up'        => 'boolean',
            'g_force'        => 'float',
            'throttle_pct'   => 'float',
            'eng_n1_avg_pct' => 'float',
            'eng_n2_avg_pct' => 'float',
            'flaps'          => 'integer',
            // Nullable booleans on purpose: null distinguishes "not recorded"
            // (the field is switched off in Data Config) from a real "off".
            'beacon_lights'  => 'boolean',
            'nav_lights'     => 'boolean',
            'strobe_lights'  => 'boolean',
            'landing_lights' => 'boolean',
            'logo_lights'    => 'boolean',
            'taxi_lights'    => 'boolean',
            'wing_lights'    => 'boolean',
        ];
    }

    /**
     * This keeps things backwards compatible with previous versions
     * which send in altitude only
     */
    protected function altitude(): Attribute
    {
        return Attribute::make(
            get: fn (mixed $_, array $attrs): float => (float) $attrs['altitude_msl'],
            set: function (mixed $value): array {
                $ret = [];
                if (!array_key_exists('altitude_agl', $this->attributes)) {
                    $ret['altitude_agl'] = (float) $value;
                }

                if (!array_key_exists('altitude_msl', $this->attributes)) {
                    $ret['altitude_msl'] = (float) $value;
                }

                return $ret;
            }
        );
    }

    #[Scope]
    protected function flightPath(Builder $query): void
    {
        $query->where('type', AcarsType::FLIGHT_PATH);
    }

    #[Scope]
    protected function forPirep(Builder $query, string $pirepId): void
    {
        $query->where('pirep_id', $pirepId);
    }

    #[Scope]
    protected function ofType(Builder $query, AcarsType|int $type): void
    {
        $query->where('type', $type);
    }

    #[Scope]
    protected function orderedByCreatedAt(Builder $query, string $direction = 'asc'): void
    {
        $query->orderBy('created_at', $direction === 'desc' ? 'desc' : 'asc');
    }

    #[Scope]
    protected function orderedByOrder(Builder $query, string $direction = 'asc'): void
    {
        $query->orderBy('order', $direction === 'desc' ? 'desc' : 'asc');
    }

    #[Scope]
    protected function orderedBySimTime(Builder $query, string $direction = 'asc'): void
    {
        $query->orderBy('sim_time', $direction === 'desc' ? 'desc' : 'asc');
    }

    /**
     * Relationships
     */
    public function pirep(): BelongsTo
    {
        return $this->belongsTo(Pirep::class, 'pirep_id');
    }
}
