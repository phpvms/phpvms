<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Contracts\Resource;
use App\Models\Bid;
use Illuminate\Http\Request;
use Override;

/**
 * @mixin Bid
 */
class BidResource extends Resource
{
    #[Override]
    public function toArray(Request $request): array
    {
        $res = parent::toArray($request);
        if ($this->resource->relationLoaded('aircraft') && $this->aircraft !== null) {
            $res['aircraft'] = $this->withAircraftIcaos($res['aircraft'], $this->aircraft);
        }
        $res['flight'] = new BidFlightResource($this->flight);

        return $res;
    }
}
