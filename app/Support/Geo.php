<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Canonical great-circle geometry helpers (nautical miles).
 *
 * Mirrors `resources/js/apps/admin/routeforge/lib/geo.ts` byte-for-byte (same
 * Earth radius, same haversine arithmetic) so client-side preview distances
 * and server-side `/preview-airports` decoration stay consistent. Keep the
 * two implementations in sync by reference: if you change the formula here,
 * change `geo.ts` to match (and vice versa).
 */
final class Geo
{
    /** Earth radius in nautical miles used by the haversine formula. */
    public const float EARTH_RADIUS_NM = 3440.065;

    /**
     * Great-circle distance in nautical miles between two lat/lon points.
     *
     * Latitudes and longitudes are decimal degrees. Identical endpoints
     * return `0.0`. Caller is responsible for filtering coordinates that
     * are unknown (`null` lat / lon) before invoking — this helper assumes
     * both points are well-defined.
     */
    public static function haversineNm(float $latA, float $lonA, float $latB, float $lonB): float
    {
        $phi1 = deg2rad($latA);
        $phi2 = deg2rad($latB);
        $dPhi = deg2rad($latB - $latA);
        $dLambda = deg2rad($lonB - $lonA);

        $a = sin($dPhi / 2) ** 2
            + cos($phi1) * cos($phi2) * sin($dLambda / 2) ** 2;
        $c = 2 * asin(min(1.0, sqrt($a)));

        return self::EARTH_RADIUS_NM * $c;
    }

    /**
     * The great circle from A to B as [lon, lat] points, one every ~150 nm (2 to 65 points),
     * rounded to 3 decimals. Longitudes are unwrapped past ±180 so a line across the
     * antimeridian stays continuous on a web map.
     *
     * @return list<array{0: float, 1: float}>
     */
    public static function greatCircle(float $latA, float $lonA, float $latB, float $lonB): array
    {
        $steps = max(1, min(64, (int) ceil(self::haversineNm($latA, $lonA, $latB, $lonB) / 150)));

        [$phi1, $lambda1, $phi2, $lambda2] = array_map(deg2rad(...), [$latA, $lonA, $latB, $lonB]);
        $d = 2 * asin(min(1.0, sqrt(sin(($phi2 - $phi1) / 2) ** 2 + cos($phi1) * cos($phi2) * sin(($lambda2 - $lambda1) / 2) ** 2)));

        $points = [];
        $previous = null;

        for ($i = 0; $i <= $steps; $i++) {
            if ($d === 0.0) {
                [$lat, $lon] = $i === 0 ? [$latA, $lonA] : [$latB, $lonB];
            } else {
                $f = $i / $steps;
                $a = sin((1 - $f) * $d) / sin($d);
                $b = sin($f * $d) / sin($d);
                $x = $a * cos($phi1) * cos($lambda1) + $b * cos($phi2) * cos($lambda2);
                $y = $a * cos($phi1) * sin($lambda1) + $b * cos($phi2) * sin($lambda2);
                $z = $a * sin($phi1) + $b * sin($phi2);
                $lat = rad2deg(atan2($z, sqrt($x ** 2 + $y ** 2)));
                $lon = rad2deg(atan2($y, $x));
            }

            if ($previous !== null) {
                $lon += 360 * round(($previous - $lon) / 360);
            }

            $previous = $lon;
            $points[] = [round($lon, 3), round($lat, 3)];
        }

        return $points;
    }
}
