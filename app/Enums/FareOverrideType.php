<?php

declare(strict_types=1);

namespace App\Enums;

enum FareOverrideType: string
{
    case Amount = 'amount';
    case Percent = 'percent';
}
