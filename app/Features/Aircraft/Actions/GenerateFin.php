<?php

declare(strict_types=1);

namespace App\Features\Aircraft\Actions;

use App\Models\Aircraft;

class GenerateFin
{
    /** A FIN no aircraft of the airline has; other airlines may use it. */
    public function handle(?int $airlineId): string
    {
        do {
            $fin = (string) random_int(100, 9999);
        } while (Aircraft::query()->inFleetOf($airlineId)->where('fin', $fin)->exists());

        return $fin;
    }
}
