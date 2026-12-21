<?php

namespace App\Models;

use App\Contracts\Model;
use App\Features\AircraftHolds\Contracts\HoldsAircraft;
use App\Observers\SimBriefObserver;
use App\Support\Dto\SimBriefOfp\SimBriefOfp;
use Database\Factories\SimBriefFactory;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\WithoutIncrementing;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Override;

/**
 * @property string      $id
 * @property string|null $static_id
 * @property int         $user_id
 * @property string|null $flight_id
 * @property string|null $pirep_id
 * @property int|null    $aircraft_id
 * @property string|null $fare_data
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property string|null $ofp_json_path
 * @property-read Aircraft|null $aircraft
 * @property-read Collection $files
 * @property-read Flight|null $flight
 * @property-read Collection $images
 * @property-read SimBriefOfp|null $ofp
 * @property-read Pirep|null $pirep
 * @property-read User|null $user
 * @property-read SimBriefOfp|null $xml deprecated, use $ofp
 *
 * @method static SimBriefFactory          factory($count = null, $state = [])
 * @method static Builder<static>|SimBrief newModelQuery()
 * @method static Builder<static>|SimBrief newQuery()
 * @method static Builder<static>|SimBrief query()
 * @method static Builder<static>|SimBrief whereAircraftId($value)
 * @method static Builder<static>|SimBrief whereCreatedAt($value)
 * @method static Builder<static>|SimBrief whereFareData($value)
 * @method static Builder<static>|SimBrief whereFlightId($value)
 * @method static Builder<static>|SimBrief whereId($value)
 * @method static Builder<static>|SimBrief whereOfpJsonPath($value)
 * @method static Builder<static>|SimBrief wherePirepId($value)
 * @method static Builder<static>|SimBrief whereUpdatedAt($value)
 * @method static Builder<static>|SimBrief whereUserId($value)
 *
 * @mixin \Eloquent
 */
#[ObservedBy(SimBriefObserver::class)]
#[WithoutIncrementing]
class SimBrief extends Model implements HoldsAircraft
{
    /** @use HasFactory<SimBriefFactory> */
    use HasFactory;

    public $table = 'simbrief';

    /**
     * The primary key is SimBrief's own OFP id, a string. Without this the model
     * inherits Eloquent's default int key type and casts the id on read, which
     * breaks any consumer typed against the `@property string $id` above —
     * `SimBriefBriefingData` among them. `SimBriefAttempt` already declares this.
     */
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'static_id',
        'user_id',
        'flight_id',
        'aircraft_id',
        'pirep_id',
        'ofp_json_path',
        'fare_data',
        'created_at',
        'updated_at',
    ];

    protected function ofp(): Attribute
    {
        return Attribute::make(get: function (): ?SimBriefOfp {
            if (empty($this->attributes['ofp_json_path'])) {
                return null;
            }

            $ofp = Storage::json($this->attributes['ofp_json_path']);
            if ($ofp === null) {
                return null;
            }

            return SimBriefOfp::from($ofp);
        });
    }

    /**
     * @deprecated 7.x themes read `$simbrief->xml`; use `ofp`.
     */
    protected function xml(): Attribute
    {
        return Attribute::make(get: fn (): ?SimBriefOfp => $this->ofp);
    }

    /**
     * Returns a list of images
     */
    protected function images(): Attribute
    {
        return Attribute::make(get: function (): Collection {
            $images = collect();
            $ofp = $this->ofp;
            if ($ofp === null) {
                return $images;
            }

            $base_url = $ofp->images->directory;
            foreach ($ofp->images->map as $image) {
                $images->push([
                    'name' => $image->name,
                    'url'  => $base_url.$image->link,
                ]);
            }

            return $images;
        });
    }

    /**
     * Return all of the flight plans
     */
    protected function files(): Attribute
    {
        return Attribute::make(get: function (): Collection {
            $flightplans = collect();
            $ofp = $this->ofp;
            if ($ofp === null) {
                return $flightplans;
            }

            $base_url = $ofp->fms_downloads->directory;

            foreach ($ofp->fms_downloads->files as $file) {
                $flightplans->push([
                    'name' => $file->name,
                    'url'  => $base_url.$file->link,
                ]);
            }

            return $flightplans;
        });
    }

    /*
     * Relationships
     */
    public function aircraft(): BelongsTo
    {
        return $this->belongsTo(Aircraft::class, 'aircraft_id');
    }

    public function flight(): BelongsTo
    {
        return $this->belongsTo(Flight::class, 'flight_id');
    }

    public function pirep(): BelongsTo
    {
        return $this->belongsTo(Pirep::class, 'pirep_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function aircraftHoldLabel(): string
    {
        $flight = $this->flight->ident ?? ($this->flight_id !== null ? 'flight '.$this->flight_id : 'OFP '.$this->id);
        $pilot = $this->user->ident ?? 'pilot '.$this->user_id;

        return __('aircraft.hold_label.ofp', ['flight' => $flight, 'pilot' => $pilot]);
    }

    public function aircraftHoldUrl(): ?string
    {
        return null;
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
        ];
    }
}
