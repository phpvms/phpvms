<?php

namespace App\Contracts;

use App\Support\Resources\CustomAnonymousResourceCollection;
use App\Support\Resources\CustomPaginatedResourceResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Pagination\AbstractPaginator;
use Override;

/**
 * Base class for a resource/response
 */
class Resource extends JsonResource
{
    final public function __construct($resource)
    {
        parent::__construct($resource);
    }

    /**
     * Iterate through the list of $fields and check if they're a "Unit"
     * If they are, then add the response
     */
    public function checkUnitFields(array &$response, array $fields): void
    {
        foreach ($fields as $f) {
            $response[$f] = $this->{$f} instanceof Unit ? $this->{$f}->getResponseUnits() : $this->{$f};
        }
    }

    /**
     * Customize the response to exclude all the extra data that isn't used. Based on:
     * https://gist.github.com/derekphilipau/4be52164a69ce487dcd0673656d280da
     *
     * @param  Request      $request
     * @return JsonResponse
     */
    #[Override] // @pest-ignore-type
    public function toResponse($request)
    {
        return $this->resource instanceof AbstractPaginator
                    ? new CustomPaginatedResourceResponse($this)->toResponse($request)
                    : parent::toResponse($request);
    }

    /**
     * @param  mixed                             $resource
     * @return CustomAnonymousResourceCollection
     */
    #[Override] // @pest-ignore-type
    public static function collection($resource)
    {
        return tap(new CustomAnonymousResourceCollection($resource, static::class), function (CustomAnonymousResourceCollection $collection): void {
            if (property_exists(static::class, 'preserveKeys')) {
                // TODO: figure out what is this preserveKeys thing and whether we still need this
                // @phpstan-ignore-next-line
                $collection->preserveKeys = new static([])->preserveKeys === true;
            }
        });
    }

    /**
     * Set the `{dpt,arr,alt}_airport_id` fields to ICAO codes. An airport added
     * from the catalog keeps the catalog id (VHHH can be `okXYmcTgaLmK`), and
     * API clients such as vmsACARS read these fields as ICAOs. The airport
     * relations are eager loaded for these, so drop them from the response to
     * keep its shape.
     */
    protected function withAirportIcaos(array $res): array
    {
        foreach (['dpt', 'arr', 'alt'] as $leg) {
            unset($res[$leg.'_airport']);
            $id = $this->resource->{$leg.'_airport_id'};
            if (filled($id)) {
                $this->resource->loadMissing($leg.'_airport');
                $res[$leg.'_airport_id'] = $this->resource->{$leg.'_airport'}?->icao ?: $id;
            }
        }

        return $res;
    }
}
