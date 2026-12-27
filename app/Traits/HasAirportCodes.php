<?php

declare(strict_types=1);

namespace App\Traits;

use App\Models\Airport;
use Illuminate\Database\Eloquent\Casts\Attribute;

/**
 * `dpt_icao`, `arr_icao` and `alt_icao`: what to show a person or send to an
 * outside service. The `*_airport_id` columns are keys, and an airport added
 * from the catalog keeps the catalog id, which is not its ICAO.
 *
 * @property-read string|null $dpt_icao
 * @property-read string|null $arr_icao
 * @property-read string|null $alt_icao
 */
trait HasAirportCodes
{
    protected function dptIcao(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->airportCode('dpt'));
    }

    protected function arrIcao(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->airportCode('arr'));
    }

    protected function altIcao(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->airportCode('alt'));
    }

    private function airportCode(string $leg): ?string
    {
        $id = $this->{$leg.'_airport_id'};
        if (blank($id)) {
            return null;
        }

        $relation = $leg.'_airport';
        // A diversion changes the id on a model whose relation is already loaded.
        if ($this->relationLoaded($relation) && $this->getRelation($relation)?->id !== $id) {
            $this->unsetRelation($relation);
        }

        $this->loadMissing($relation);
        $airport = $this->getRelation($relation);
        if ($airport?->exists) {
            return $airport->icao ?: $id;
        }

        // The relation skips a soft-deleted airport, which still has its code.
        return Airport::onlyTrashed()->whereKey($id)->value('icao') ?: $id;
    }
}
