<?php

declare(strict_types=1);

namespace App\Features\Aircraft\Actions;

use App\Models\Aircraft;

class GenerateFin
{
    public function handle(): string
    {
        do {
            $fin = (string) random_int(100, 9999);
        } while (Aircraft::withTrashed()->where('fin', $fin)->exists());

        return $fin;
    }
}
