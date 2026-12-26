<?php

namespace App\Models;

use App\Contracts\Model;
use App\Enums\PirepFieldSource;
use App\Enums\PirepFieldType;
use App\Traits\HasSlug;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Override;

/**
 * @property int                 $id
 * @property string              $pirep_id
 * @property string              $name
 * @property string|null         $slug
 * @property string|null         $value
 * @property PirepFieldType|null $type
 * @property string|null         $units
 * @property PirepFieldSource    $source
 * @property Carbon|null         $created_at
 * @property Carbon|null         $updated_at
 * @property-read Pirep|null $pirep
 * @property-read bool $read_only
 * @property-read float|bool|Carbon|string|null $typed_value
 *
 * @method static Builder<static>|PirepFieldValue newModelQuery()
 * @method static Builder<static>|PirepFieldValue newQuery()
 * @method static Builder<static>|PirepFieldValue query()
 * @method static Builder<static>|PirepFieldValue whereCreatedAt($value)
 * @method static Builder<static>|PirepFieldValue whereId($value)
 * @method static Builder<static>|PirepFieldValue whereName($value)
 * @method static Builder<static>|PirepFieldValue wherePirepId($value)
 * @method static Builder<static>|PirepFieldValue whereSlug($value)
 * @method static Builder<static>|PirepFieldValue whereSource($value)
 * @method static Builder<static>|PirepFieldValue whereUpdatedAt($value)
 * @method static Builder<static>|PirepFieldValue whereValue($value)
 *
 * @mixin \Eloquent
 */
class PirepFieldValue extends Model
{
    use HasSlug;

    public $table = 'pirep_field_values';

    protected $fillable = [
        'pirep_id',
        'name',
        'slug',
        'value',
        'type',
        'units',
        'source',
    ];

    public static array $rules = [
        'name' => 'required',
    ];

    /**
     * When setting the name attribute, also set the slug
     */
    public function name(): Attribute
    {
        return Attribute::make(
            set: fn (?string $name): array => [
                'name' => $name,
                'slug' => Str::slug($name),
            ]
        );
    }

    /**
     * If it was filled in from ACARS, then it's read only
     */
    public function readOnly(): Attribute
    {
        return Attribute::make(
            get: fn (mixed $_, array $attrs): bool => $this->source === PirepFieldSource::ACARS
        );
    }

    /**
     * `value`, cast per the ACARS-declared `type`: NUMBER → float, BOOLEAN →
     * bool, TIMESTAMP → Carbon. TEXT or an untyped row returns the raw string,
     * so this is safe to use on any field value.
     */
    public function typedValue(): Attribute
    {
        return Attribute::make(
            get: fn (): float|bool|Carbon|string|null => $this->value === null ? null : match ($this->type) {
                PirepFieldType::NUMBER    => (float) $this->value,
                PirepFieldType::BOOLEAN   => filter_var($this->value, FILTER_VALIDATE_BOOLEAN),
                PirepFieldType::TIMESTAMP => Carbon::parse($this->value),
                default                   => $this->value,
            }
        );
    }

    /**
     * Relationships
     */
    public function pirep(): BelongsTo
    {
        return $this->belongsTo(Pirep::class, 'pirep_id');
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'source' => PirepFieldSource::class,
            'type'   => PirepFieldType::class,
        ];
    }
}
