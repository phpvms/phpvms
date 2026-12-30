<?php

namespace App\Casts;

use App\Support\Units\Mass;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use PhpUnitsOfMeasure\Exception\NonNumericValue;
use PhpUnitsOfMeasure\Exception\NonStringUnitName;

class MassCast implements CastsAttributes
{
    /**
     * Transform the attribute from the underlying model values.
     *
     * @param Model $model
     * @param mixed $value
     */
    public function get($model, string $key, $value, array $attributes): mixed
    {
        if ($value instanceof Mass) {
            return $value;
        }

        // Mass turns null into 0, and a cast object is written back on the next save.
        if ($value === null) {
            return null;
        }

        try {
            return Mass::make($value, config('phpvms.internal_units.mass'));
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
        if ($value instanceof Mass) {
            return $value->toUnit(config('phpvms.internal_units.mass'));
        }

        return $value;
    }
}
