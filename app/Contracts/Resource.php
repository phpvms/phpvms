<?php

namespace App\Contracts;

use App\Models\Aircraft;
use App\Support\Resources\CustomAnonymousResourceCollection;
use App\Support\Resources\CustomPaginatedResourceResponse;
use Illuminate\Database\Eloquent\Model;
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
     * Set airport id columns to ICAO codes: the flight legs unless told
     * otherwise. An airport added from the catalog keeps the catalog id (VHHH
     * can be `okXYmcTgaLmK`), and API clients such as vmsACARS read these
     * fields as ICAOs. The relations are eager loaded for these, so drop them
     * from the response to keep its shape.
     *
     * @param array<string, string> $columns column => airport relation
     */
    protected function withAirportIcaos(
        array $res,
        ?Model $model = null,
        array $columns = ['dpt_airport_id' => 'dpt_airport', 'arr_airport_id' => 'arr_airport', 'alt_airport_id' => 'alt_airport'],
    ): array {
        $model ??= $this->resource;

        foreach ($columns as $column => $relation) {
            unset($res[$relation]);
            $id = $model->{$column};
            if (filled($id)) {
                $model->loadMissing($relation);
                $res[$column] = $model->{$relation}?->icao ?: $id;
            }
        }

        return $res;
    }

    /** An aircraft's airport and hub, and the hub of its subfleet when that is in the response. */
    protected function withAircraftIcaos(array $res, Aircraft $aircraft): array
    {
        $res = $this->withAirportIcaos($res, $aircraft, ['airport_id' => 'airport', 'hub_id' => 'home']);

        if ($aircraft->relationLoaded('subfleet') && $aircraft->subfleet !== null) {
            $res['subfleet'] = $this->withAirportIcaos($res['subfleet'], $aircraft->subfleet, ['hub_id' => 'home']);
        }

        return $res;
    }
}
