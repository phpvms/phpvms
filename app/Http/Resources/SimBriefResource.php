<?php

namespace App\Http\Resources;

use App\Contracts\Resource;
use App\Models\Fare;
use App\Models\SimBrief;
use Exception;
use Illuminate\Http\Resources\MissingValue;
use Illuminate\Support\Arr;
use Override;
use stdClass;

/**
 * @mixin SimBrief
 */
class SimBriefResource extends Resource
{
    #[Override]
    public function toArray($request): array
    {
        $data = [
            'id'          => $this->id,
            'aircraft_id' => $this->aircraft_id,
            // The briefing route is keyed by flight; an OFP attached to a filed PIREP has none
            'url' => $this->flight_id
                ? url(route('api.flights.briefing', ['id' => $this->flight_id]))
                : null,
        ];

        $fares = collect();

        try {
            if (!empty($this->fare_data)) {
                $fare_data = json_decode($this->fare_data, true);
                foreach ($fare_data as $fare) {
                    $newFare = new Fare($fare);
                    $newFare->count = $fare['count'];
                    $fares->push($newFare);
                }
            }
        } catch (Exception) {
            // Invalid fare data
        }

        if (!($this->whenLoaded('aircraft') instanceof MissingValue)) {
            /** @var stdClass $resource */
            $resource = (object) $this->aircraft->subfleet;
            // Keep the loaded airports, so the aircraft's codes cost no more queries.
            $resource->aircraft = $this->aircraft->withoutRelations()
                ->setRelations(Arr::only($this->aircraft->getRelations(), ['airport', 'home']));
            $resource->fares = $fares;
            $data['subfleet'] = new BidSubfleetResource($resource);
        }

        return $data;
    }
}
