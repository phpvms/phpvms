<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Contracts\Resource;
use App\Models\Aircraft;
use App\Models\Subfleet;
use App\Services\FareService;
use Illuminate\Http\Request;
use Override;
use WeakMap;

/**
 * @mixin Subfleet
 */
class SubfleetResource extends Resource
{
    #[Override]
    public function toArray(Request $request): array
    {
        // `aircraft` is set below, so don't serialise the relation twice.
        $res = $this->resource->withoutRelation('aircraft')->toArray();

        // Apply subfleet-level fare overrides at the response boundary.
        // The access-control loader no longer bakes these in (the financial
        // path through FareService::saveToPirep recomputes server-side at
        // file time and is independent of the loader).
        $fares = app(FareService::class)->getForSubfleet($this->resource);
        $res['fares'] = FareResource::collection($fares);

        $res['aircraft'] = $this->aircraftArrays($request);

        return $res;
    }

    /**
     * Flights on a page share most of their subfleets, and the eager load gives
     * those the same Aircraft instances. Convert each one once per request.
     *
     * @return list<array<string, mixed>>
     */
    private function aircraftArrays(Request $request): array
    {
        /** @var WeakMap<Aircraft, array> $converted */
        $converted = $request->attributes->get(self::class) ?? new WeakMap();
        $request->attributes->set(self::class, $converted);

        return $this->aircraft
            ->map(fn (Aircraft $aircraft): array => $converted[$aircraft] ??= AircraftResource::make($aircraft)->resolve($request))
            ->values()
            ->all();
    }
}
