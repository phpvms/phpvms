<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * What the amount of a per-flight expense is multiplied by
 */
enum ExpenseUnit: string implements HasLabel
{
    case FLIGHT = 'flight';
    case TONNE = 'tonne';
    case PASSENGER = 'passenger';
    case MINUTE = 'minute';

    public function getLabel(): string
    {
        return match ($this) {
            self::FLIGHT    => __('expenses.unit.flight'),
            self::TONNE     => __('expenses.unit.tonne'),
            self::PASSENGER => __('expenses.unit.passenger'),
            self::MINUTE    => __('expenses.unit.minute'),
        };
    }
}
