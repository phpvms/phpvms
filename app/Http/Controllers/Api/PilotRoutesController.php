<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Contracts\Controller;
use App\Features\Profile\Actions\PilotRouteMap;
use App\Models\User;
use Illuminate\Http\JsonResponse;

/**
 * GET /api/pilots/{id}/routes: the pilot's last 50 distinct routes as GeoJSON.
 * Public, like the profile page that draws it.
 */
class PilotRoutesController extends Controller
{
    public function __invoke(int $id, PilotRouteMap $routes): JsonResponse
    {
        $user = User::query()->findOrFail($id);

        return response()
            ->json($routes->handle($user))
            ->header('Content-Type', 'application/geo+json')
            ->setPublic()
            ->setMaxAge(300);
    }
}
