<?php

declare(strict_types=1);

namespace App\Models;

use App\Contracts\Model;
use App\Support\Countries;
use Database\Factories\CountryFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\WithoutIncrementing;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * A selectable country, keyed on its lowercase ISO 3166-1 alpha-2 code.
 *
 * @property string $code
 * @property string $name
 * @property bool   $enabled
 *
 * @method static CountryFactory factory($count = null, $state = [])
 */
#[WithoutIncrementing]
class Country extends Model
{
    /** @use HasFactory<CountryFactory> */
    use HasFactory;

    public $table = 'countries';

    public $timestamps = true;

    protected $primaryKey = 'code';

    protected $keyType = 'string';

    protected $fillable = [
        'code',
        'name',
        'enabled',
    ];

    protected static function booted(): void
    {
        static::saved(static fn () => Countries::flush());
    }

    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
        ];
    }

    /**
     * Only countries an operator has left enabled.
     *
     * @param Builder<Country> $query
     */
    #[Scope]
    protected function enabled(Builder $query): void
    {
        $query->where('enabled', true);
    }
}
