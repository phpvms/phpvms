<?php

declare(strict_types=1);

namespace App\Enums;

use App\Support\Money;
use Filament\Support\Contracts\HasLabel;

enum FareOverrideType: string implements HasLabel
{
    case Amount = 'amount';
    case Percent = 'percent';

    public function getLabel(): string
    {
        return match ($this) {
            self::Amount  => Money::currency()->getSymbol(),
            self::Percent => '%',
        };
    }
}
