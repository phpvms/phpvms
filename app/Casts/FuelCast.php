<?php

namespace App\Casts;

use App\Support\Units\Fuel;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use PhpUnitsOfMeasure\Exception\NonNumericValue;
use PhpUnitsOfMeasure\Exception\NonStringUnitName;

class FuelCast implements CastsAttributes
{
    /**
     * Transform the attribute from the underlying model values.
     *
     * @param Model $model
     * @param mixed $value
     */
    public function get($model, string $key, $value, array $attributes): mixed
    {
        if ($value instanceof Fuel) {
            return $value;
        }

        try {
            return Fuel::make($value, config('phpvms.internal_units.fuel'));
        } catch (NonNumericValue) {
        } catch (NonStringUnitName) {
            return $value;
        }

        return $value;
    }

    /**
     * Transform the attribute to its underlying model values.
     *
     * @param Model $model
     * @param mixed $value
     */
    public function set($model, string $key, $value, array $attributes): mixed
    {
        if ($value instanceof Fuel) {
            return $value->toUnit(config('phpvms.internal_units.fuel'));
        }

        return $value;
    }
}
