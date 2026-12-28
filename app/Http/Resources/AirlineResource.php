<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Contracts\Resource;
use App\Models\Airline;
use Override;

/**
 * @mixin Airline
 */
class AirlineResource extends Resource
{
    #[Override]
    public function toArray($request): array
    {
        return [
            'id'      => $this->id,
            'icao'    => $this->icao,
            'iata'    => $this->iata,
            'name'    => $this->name,
            'country' => $this->country,
            'logo'    => $this->logo_url,
            // 'active' => $this->active,
            // 'created_at' => $this->created_at,
            // 'updated_at' => $this->updated_at,
        ];
    }
}
