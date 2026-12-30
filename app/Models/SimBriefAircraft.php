<?php

namespace App\Models;

use App\Contracts\Model;
use App\Traits\ForAircraftType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Override;

/**
 * @property int         $id
 * @property string      $icao
 * @property string      $name
 * @property string|null $details
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, SimBriefAirframe> $sbairframes
 * @property-read int|null $sbairframes_count
 *
 * @method static Builder<static>|SimBriefAircraft newModelQuery()
 * @method static Builder<static>|SimBriefAircraft newQuery()
 * @method static Builder<static>|SimBriefAircraft query()
 * @method static Builder<static>|SimBriefAircraft whereCreatedAt($value)
 * @method static Builder<static>|SimBriefAircraft whereDetails($value)
 * @method static Builder<static>|SimBriefAircraft whereIcao($value)
 * @method static Builder<static>|SimBriefAircraft whereId($value)
 * @method static Builder<static>|SimBriefAircraft whereName($value)
 * @method static Builder<static>|SimBriefAircraft whereUpdatedAt($value)
 *
 * @mixin \Eloquent
 */
class SimBriefAircraft extends Model
{
    use ForAircraftType;

    public $table = 'simbrief_aircraft';

    protected $fillable = [
        'id',
        'icao',
        'name',
        'details',
    ];

    public static array $rules = [
        'icao'    => 'required|string',
        'name'    => 'required|string',
        'details' => 'nullable',
    ];

    // Relationships
    public function sbairframes(): HasMany
    {
        return $this->hasMany(SimBriefAirframe::class, 'icao', 'icao');
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'icao' => 'string',
            'name' => 'string',
        ];
    }
}
