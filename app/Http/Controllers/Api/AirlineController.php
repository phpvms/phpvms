<?php

namespace App\Http\Controllers\Api;

use App\Contracts\Controller;
use App\Http\Resources\AirlineResource;
use App\Models\Airline;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AirlineController extends Controller
{
    /**
     * Return all the airlines, paginated
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $airlines = Airline::active()->orderBy('name')->paginate();

        return AirlineResource::collection($airlines);
    }

    /**
     * Return a specific airline
     */
    public function get(int $id): AirlineResource
    {
        return new AirlineResource(Airline::findOrFail($id));
    }
}
