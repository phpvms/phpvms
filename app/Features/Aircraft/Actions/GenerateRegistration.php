<?php

declare(strict_types=1);

namespace App\Features\Aircraft\Actions;

use App\Models\Aircraft;

class GenerateRegistration
{
    /**
     * A free registration in the format of the country. No country, or one
     * without a known format, gets the US N-number.
     */
    public function handle(?string $country): string
    {
        $formats = config('aircraft.registration');
        $format = $formats[strtolower((string) $country)] ?? $formats['us'];

        // The FAA leaves I and O out of N-numbers: they read as 1 and 0.
        $letters = $format === $formats['us'] ? 'ABCDEFGHJKLMNPQRSTUVWXYZ' : 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';

        do {
            $registration = (string) preg_replace_callback(
                '/[#?]/',
                fn (array $match): string => $match[0] === '#' ? (string) random_int(0, 9) : $letters[random_int(0, strlen($letters) - 1)],
                $format,
            );
            // A US number never starts with zero.
            $registration = (string) preg_replace('/^N0/', 'N1', $registration);
        } while (Aircraft::withTrashed()->where('registration', $registration)->exists());

        return $registration;
    }
}
