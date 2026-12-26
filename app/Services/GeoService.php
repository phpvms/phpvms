<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\Service;
use App\Enums\AcarsType;
use App\Models\Acars;
use App\Models\Airport;
use App\Models\Flight;
use App\Models\Navdata;
use App\Models\Pirep;
use App\Support\GeoJson;
use Exception;
use GeoJson\Feature\FeatureCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use League\Geotools\Coordinate\Coordinate;
use League\Geotools\Distance\Distance;
use League\Geotools\Exception\InvalidArgumentException;
use League\Geotools\Geotools;
use League\Geotools\Vertex\Vertex;
use Throwable;

class GeoService extends Service
{
    /**
     * @param int $maxTrailPoints The most breadcrumbs a live trail is drawn from, as in the map API.
     *                            A parameter so a test can bind a small cap.
     */
    public function __construct(
        private readonly int $maxTrailPoints = 5000,
    ) {}

    /**
     * Determine the closest set of coordinates from the starting position
     *
     * @param  array $coordStart
     * @return mixed
     *
     * @throws InvalidArgumentException
     */
    public function getClosestCoords($coordStart, array $all_coords)
    {
        $distance = [];
        $geotools = new Geotools();
        $start = new Coordinate($coordStart);

        foreach ($all_coords as $coords) {
            $coord = new Coordinate($coords);
            /** @var Distance $dist */
            $dist = $geotools->distance()->setFrom($start)->setTo($coord);
            $distance[] = $dist->greatCircle();
        }

        $distance = collect($distance);
        $min = $distance->min();

        return $all_coords[$distance->search($min, true)];
    }

    /**
     * Great-circle distance between two airports, in nautical miles. Returns
     * null when either airport is missing usable coordinates or the distance
     * cannot be computed, so callers can fall back to a stored distance.
     */
    public function airportDistance(Airport $from, Airport $to): ?float
    {
        if (blank($from->lat) || blank($from->lon) || blank($to->lat) || blank($to->lon)) {
            return null;
        }

        try {
            $geotools = new Geotools();
            /** @var Distance $dist */
            $dist = $geotools->distance()
                ->setFrom(new Coordinate([(float) $from->lat, (float) $from->lon]))
                ->setTo(new Coordinate([(float) $to->lat, (float) $to->lon]));
            $meters = $dist->greatCircle();
        } catch (Throwable $throwable) {
            Log::warning('Auto fare price: unable to compute great-circle distance: '.$throwable->getMessage());

            return null;
        }

        // greatCircle() returns meters; 1 nautical mile = 1852 meters exactly.
        return $meters / 1852.0;
    }

    /**
     * Pass in a route string, with the departure/arrival airports, and the
     * starting coordinates. Return the route points that have been found
     * from the `navdata` table
     *
     * @param $dep_icao     string  ICAO to ignore
     * @param $arr_icao     string  ICAO to ignore
     * @param $start_coords array   Starting point, [x, y]
     * @param $route        string  Textual route
     */
    public function getCoordsFromRoute($dep_icao, $arr_icao, $start_coords, $route): array
    {
        $coords = [];
        $filter_points = [$dep_icao, $arr_icao, 'SID', 'STAR'];

        /** @var Collection<int, Acars> $split_route */
        $split_route = collect(explode(' ', (string) $route))->transform(function ($point): false|string {
            if ($point === '' || $point === '0') {
                return false;
            }

            return strtoupper(trim($point));
        })->filter(fn ($point): bool => $point !== '' && $point !== '0' && !\in_array($point, $filter_points, true));

        foreach ($split_route as $route_point) {
            Log::debug('Looking for '.$route_point);

            try {
                $points = Navdata::where('id', $route_point)->get();
            } catch (Exception $e) {
                Log::error($e->getMessage());

                continue;
            }

            $point = null;
            $size = \count($points);

            if ($size === 0) {
                continue;
            }

            if ($size === 1) {
                $point = $points[0];
                Log::debug('name: '.$point->id.' - '.$point->lat.'x'.$point->lon);
                $coords[] = $point;

                continue;
            }

            // Find the point with the shortest distance
            Log::info('found '.$size.' for '.$route_point);

            // Get the start point and then reverse the lat/lon reference
            // If the first point happens to have multiple possibilities, use
            // the starting point that was passed in
            if ($coords !== []) {
                $start_point = $coords[\count($coords) - 1];
                $start_point = [$start_point->lat, $start_point->lon];
            } else {
                $start_point = $start_coords;
            }

            // Put all of the lat/lon sets into an array to pick of what's clsest
            // to the starting point
            $potential_coords = [];
            foreach ($points as $point) {
                $potential_coords[] = [$point->lat, $point->lon];
            }

            // returns an array with the closest lat/lon to start point
            $closest_coords = $this->getClosestCoords($start_point, $potential_coords);
            foreach ($points as $point) {
                if ($point->lat === $closest_coords[0] && $point->lon === $closest_coords[1]) {
                    break;
                }
            }

            if ($point === null) {
                continue;
            }

            $coords[] = $point;
        }

        return $coords;
    }

    /**
     * Determine the center point between two sets of coordinates
     *
     *
     *
     * @throws InvalidArgumentException
     */
    public function getCenter($latA, $lonA, $latB, $lonB): array
    {
        $geotools = new Geotools();
        $coordA = new Coordinate([$latA, $lonA]);
        $coordB = new Coordinate([$latB, $lonB]);

        /** @var Vertex $vertex */
        $vertex = $geotools->vertex()->setFrom($coordA)->setTo($coordB);
        $middlePoint = $vertex->middle();

        return [
            $middlePoint->getLatitude(),
            $middlePoint->getLongitude(),
        ];
    }

    /**
     * Read an array/relationship of ACARS model points
     */
    public function getFeatureFromAcars(Pirep $pirep): array
    {
        // Get the two airports
        $airports = new GeoJson();
        $airports->addPoint($pirep->dpt_airport->lat, $pirep->dpt_airport->lon, [
            'name' => $pirep->dpt_airport->name,
            'icao' => $pirep->dpt_airport->icao,
            'type' => 'D',
        ]);

        $airports->addPoint($pirep->arr_airport->lat, $pirep->arr_airport->lon, [
            'name' => $pirep->arr_airport->name,
            'icao' => $pirep->arr_airport->icao,
            'type' => 'A',
        ]);

        $route = new GeoJson();

        // Map refreshes reload this, so it is capped, newest points kept, with only the columns drawn.
        // Rows without a created_at (written by updateOrInsert) sort last: Postgres would put them first.
        $actual_route = Acars::query()
            ->where(['pirep_id' => $pirep->id, 'type' => AcarsType::FLIGHT_PATH])
            ->orderByRaw('created_at is null')
            ->orderBy('created_at', 'desc')
            ->limit($this->maxTrailPoints)
            ->get(['lat', 'lon', 'altitude_msl'])
            ->reverse()
            ->values();
        foreach ($actual_route as $point) {
            $route->addPoint($point->lat, $point->lon, [
                'pirep_id' => $pirep->id,
                'alt'      => $point->altitude,
                // 'popup'    => 'GS: '.$point->gs.'<br />Alt: '.$point->altitude,
            ]);
        }

        // Breadcrumbs and the live position move at different cadences, so the
        // trail can end minutes behind the marker. Appending closes that gap - a
        // real reported point, not an interpolated one.
        $live = $pirep->position;
        $last = $actual_route->last();

        if ($live !== null
            && ($last === null
                || (float) $last->lat !== (float) $live->lat
                || (float) $last->lon !== (float) $live->lon)
        ) {
            $route->addPoint($live->lat, $live->lon, [
                'pirep_id' => $pirep->id,
                'alt'      => $live->altitude,
            ]);
        }

        return [
            // If there is a position update from ACARS, show where it is
            // Otherwise, just assume it's at the arrival airport currently
            'position' => [
                'lat' => optional($pirep->position)->lat ?? $pirep->arr_airport->lat,
                'lon' => optional($pirep->position)->lon ?? $pirep->arr_airport->lon,
            ],
            'line'     => $route->getLine(),
            'points'   => $route->getPoints(),
            'airports' => [
                'a' => [
                    'icao' => $pirep->arr_airport->icao,
                    'lat'  => $pirep->arr_airport->lat,
                    'lon'  => $pirep->arr_airport->lon,
                ],
                'd' => [
                    'icao' => $pirep->dpt_airport->icao,
                    'lat'  => $pirep->dpt_airport->lat,
                    'lon'  => $pirep->dpt_airport->lon,
                ],
            ],
        ];
    }

    /**
     * Return a single feature point for the
     *
     * @param \Illuminate\Database\Eloquent\Collection<int, Pirep> $pireps
     */
    public function getFeatureForLiveFlights(\Illuminate\Database\Eloquent\Collection $pireps): FeatureCollection
    {
        $flight = new GeoJson();

        foreach ($pireps as $pirep) {
            $point = $pirep->position;
            if (!$point) {
                continue;
            }

            $flight->addPoint($point->lat, $point->lon, [
                'pirep_id' => $pirep->id,
                'alt'      => $point->altitude,
                'heading'  => $point->heading ?: 0,
            ]);
        }

        return $flight->getPoints();
    }

    /**
     * Return a FeatureCollection GeoJSON object
     */
    public function flightGeoJson(Flight $flight): array
    {
        $route = new GeoJson();

        // # Departure Airport
        $route->addPoint(optional($flight->dpt_airport)->lat, optional($flight->dpt_airport)->lon, [
            'name'  => $flight->dpt_airport_id,
            'popup' => e(optional($flight->dpt_airport)->full_name ?? $flight->dpt_airport_id),
            'icon'  => 'airport',
        ]);

        if ($flight->route) {
            $all_route_points = $this->getCoordsFromRoute(
                $flight->dpt_airport_id,
                $flight->arr_airport_id,
                [optional($flight->dpt_airport)->lat, optional($flight->dpt_airport)->lon],
                $flight->route
            );

            // lat, lon needs to be reversed for GeoJSON
            foreach ($all_route_points as $point) {
                $route->addPoint($point->lat, $point->lon, [
                    'name'  => $point->name,
                    'popup' => e($point->name).' ('.$point->lat.', '.$point->lon.')',
                    'icon'  => '',
                ]);
            }
        }

        $route->addPoint(optional($flight->arr_airport)->lat, optional($flight->arr_airport)->lon, [
            'name'  => $flight->arr_airport_id,
            'popup' => e(optional($flight->arr_airport)->full_name ?? $flight->arr_airport_id),
            'icon'  => 'airport',
        ]);

        return [
            'route_points'       => $route->getPoints(),
            'planned_route_line' => $route->getLine(),
        ];
    }

    /**
     * Return a GeoJSON FeatureCollection for a PIREP
     */
    public function pirepGeoJson(Pirep $pirep): array
    {
        $planned = new GeoJson();
        $actual = new GeoJson();

        /*
         * PLANNED ROUTE
         */
        $planned->addPoint(optional($pirep->dpt_airport)->lat, optional($pirep->dpt_airport)->lon, [
            'name'  => $pirep->dpt_airport_id,
            'popup' => e(optional($pirep->dpt_airport)->full_name ?? $pirep->dpt_airport_id),
        ]);

        $planned_route = Acars::query()
            ->where(['pirep_id' => $pirep->id, 'type' => AcarsType::ROUTE])
            ->orderBy('order', 'asc')
            ->get();
        foreach ($planned_route as $point) {
            $planned->addPoint($point->lat, $point->lon, [
                'name'  => $point->name,
                'popup' => e($point->name).' ('.$point->lat.', '.$point->lon.')',
            ]);
        }

        $planned->addPoint(optional($pirep->arr_airport)->lat, optional($pirep->arr_airport)->lon, [
            'name'  => $pirep->arr_airport_id,
            'popup' => e(optional($pirep->arr_airport)->full_name ?? $pirep->arr_airport_id),
            'icon'  => 'airport',
        ]);

        /**
         * ACTUAL ROUTE
         */
        $actual_route = Acars::query()
            ->where(['pirep_id' => $pirep->id, 'type' => AcarsType::FLIGHT_PATH])
            ->orderBy('created_at', 'asc')
            ->get();
        foreach ($actual_route as $point) {
            $actual->addPoint($point->lat, $point->lon, [
                'pirep_id' => $pirep->id,
                'name'     => $point->altitude,
                'popup'    => 'Spd: '.$point->gs.' kts<br />Alt: '.$point->altitude.' ft<br />Pos: '.$point->lat.', '.$point->lon,
            ]);
        }

        return [
            'planned_rte_points'  => $planned->getPoints(),
            'planned_rte_line'    => $planned->getLine(),
            'actual_route_points' => $actual->getPoints(),
            'actual_route_line'   => $actual->getLine(),
        ];
    }

    /**
     * Build a GeoJSON line for a PIREP's archived SimBrief route — used to
     * redraw the originally planned route from the `pirep_archive` blob when
     * the live Flight/Acars route data is gone.
     *
     * @param array<int, array{ident?: ?string, type?: ?string, pos_lat?: mixed, pos_long?: mixed}> $navlog
     */
    public function archivedRouteLine(array $navlog): FeatureCollection
    {
        $geo = new GeoJson();

        foreach ($navlog as $fix) {
            $geo->addPoint($fix['pos_lat'] ?? null, $fix['pos_long'] ?? null, [
                'name' => $fix['ident'] ?? null,
            ]);
        }

        return $geo->getLine();
    }
}
