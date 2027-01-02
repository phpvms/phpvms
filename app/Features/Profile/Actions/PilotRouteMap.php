<?php

declare(strict_types=1);

namespace App\Features\Profile\Actions;

use App\Enums\PirepState;
use App\Models\Airport;
use App\Models\User;
use App\Support\Geo;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * A pilot's last 50 distinct routes as a GeoJSON FeatureCollection: one great-circle
 * LineString per airport pair (A to B and B to A count once) and one Point per airport.
 *
 * One grouped query over the pilot's accepted PIREPs (user_id is indexed), so the cost
 * does not grow with a long logbook past that scan. Cached until the pilot's flight
 * count or last PIREP changes.
 */
final class PilotRouteMap
{
    public const int LIMIT = 50;

    /**
     * @return array{type: string, features: list<array<string, mixed>>}
     */
    public function handle(User $user): array
    {
        $key = 'pilot-routes:v1:'.$user->id.':'.$user->flights.':'.$user->last_pirep_id;

        return Cache::remember($key, now()->addDay(), fn (): array => $this->build($user->id));
    }

    /**
     * @return array{type: string, features: list<array<string, mixed>>}
     */
    private function build(int $userId): array
    {
        $low = 'CASE WHEN dpt_airport_id < arr_airport_id THEN dpt_airport_id ELSE arr_airport_id END';
        $high = 'CASE WHEN dpt_airport_id < arr_airport_id THEN arr_airport_id ELSE dpt_airport_id END';

        $pairs = DB::table('pireps')
            ->selectRaw("{$low} as a, {$high} as b, MAX(COALESCE(submitted_at, created_at)) as last_flown")
            ->where('user_id', $userId)
            ->where('state', PirepState::ACCEPTED->value)
            ->whereColumn('dpt_airport_id', '!=', 'arr_airport_id')
            ->groupByRaw("{$low}, {$high}")
            ->orderByDesc('last_flown')
            ->limit(self::LIMIT)
            ->get();

        $airports = Airport::withTrashed()
            ->whereIn('id', $pairs->pluck('a')->merge($pairs->pluck('b'))->unique()->all())
            ->whereNotNull('lat')
            ->whereNotNull('lon')
            ->get(['id', 'icao', 'lat', 'lon'])
            ->keyBy('id');

        $features = [];

        foreach ($pairs as $pair) {
            $a = $airports->get($pair->a);
            $b = $airports->get($pair->b);

            if ($a === null || $b === null) {
                continue;
            }

            $features[] = [
                'type'       => 'Feature',
                'properties' => ['from' => $a->icao, 'to' => $b->icao],
                'geometry'   => ['type' => 'LineString', 'coordinates' => Geo::greatCircle((float) $a->lat, (float) $a->lon, (float) $b->lat, (float) $b->lon)],
            ];
        }

        foreach ($airports as $airport) {
            $features[] = [
                'type'       => 'Feature',
                'properties' => ['icao' => $airport->icao],
                'geometry'   => ['type' => 'Point', 'coordinates' => [round((float) $airport->lon, 3), round((float) $airport->lat, 3)]],
            ];
        }

        return ['type' => 'FeatureCollection', 'features' => $features];
    }
}
