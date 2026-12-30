<?php

declare(strict_types=1);

namespace App\Features\Aircraft\Actions;

use Illuminate\Support\Arr;

class GenerateSelcal
{
    /** Four different tones (A-S without I, N and O), written as two alphabetical pairs. */
    public function handle(): string
    {
        $letters = Arr::shuffle(str_split('ABCDEFGHJKLMPQRS'));
        $pair = function (array $tones): string {
            sort($tones);

            return implode('', $tones);
        };

        return $pair(array_slice($letters, 0, 2)).'-'.$pair(array_slice($letters, 2, 2));
    }
}
