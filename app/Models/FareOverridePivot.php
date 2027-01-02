<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\FareOverrideType;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Override;

/**
 * A flight_fare or subfleet_fare row. Null means the value is inherited.
 *
 * @property float|null            $price
 * @property FareOverrideType|null $price_type
 * @property float|null            $cost
 * @property FareOverrideType|null $cost_type
 * @property float|null            $capacity
 * @property FareOverrideType|null $capacity_type
 * @property float|null            $base_price    subfleet_fare only
 * @property float|null            $per_nm        subfleet_fare only
 * @property float|null            $multiplier    subfleet_fare only
 */
class FareOverridePivot extends Pivot
{
    public const array COLUMNS = ['price', 'price_type', 'cost', 'cost_type', 'capacity', 'capacity_type'];

    public const array AUTO_PRICE_COLUMNS = ['base_price', 'per_nm', 'multiplier'];

    /** @return array<string, string> */
    #[Override]
    protected function casts(): array
    {
        return [
            'price'         => 'float',
            'price_type'    => FareOverrideType::class,
            'cost'          => 'float',
            'cost_type'     => FareOverrideType::class,
            'capacity'      => 'float',
            'capacity_type' => FareOverrideType::class,
            'base_price'    => 'float',
            'per_nm'        => 'float',
            'multiplier'    => 'float',
        ];
    }
}
