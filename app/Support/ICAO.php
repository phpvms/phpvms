<?php

declare(strict_types=1);

namespace App\Support;

use Exception;

/**
 * ICAO Helper Tools
 */
class ICAO
{
    /**
     * Create a random hex code. Eventually this may follow the format in:
     * ICAO Aeronautical Telecommunications, Annex 10, Vol. III, chapter 9
     *
     *
     * @throws Exception
     */
    public static function createHexCode(?string $country = null): string
    {
        $bytes = random_bytes(4);

        return bin2hex($bytes);
    }
}
