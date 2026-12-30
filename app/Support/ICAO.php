<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Aircraft;
use Exception;

/**
 * ICAO Helper Tools
 */
class ICAO
{
    /**
     * A 24-bit aircraft address, written as 6 hex characters. ICAO gives these out in
     * blocks per country (Annex 10, Vol. III, chapter 9); this picks a random one in the
     * country's block that no aircraft has. No country, or one without a block, gets the
     * US block, as does a country whose block is full.
     *
     * @throws Exception
     */
    public static function createHexCode(?string $country = null): string
    {
        $blocks = config('aircraft.hex_code');
        [$first, $last] = array_map(hexdec(...), $blocks[strtolower((string) $country)] ?? $blocks['us']);

        $taken = Aircraft::withTrashed()
            ->whereNotNull('hex_code')
            ->pluck('hex_code')
            ->map(fn (string $code): string => strtolower($code))
            ->filter(fn (string $code): bool => strlen($code) === 6 && hexdec($code) >= $first && hexdec($code) <= $last)
            ->flip();

        // Without this the loop below would never end. A US block cannot fill up.
        if ($taken->count() > $last - $first) {
            return self::createHexCode();
        }

        do {
            $code = sprintf('%06x', random_int((int) $first, (int) $last));
        } while ($taken->has($code));

        return $code;
    }
}
