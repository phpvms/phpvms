<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Why a pilot could not buy something. The label is what the pilot is told.
 */
enum PurchaseRefusal: string implements HasLabel
{
    /** Gone, free, or no longer for sale */
    case Unavailable = 'unavailable';

    /** Not the price the pilot confirmed */
    case PriceChanged = 'price_changed';

    case InsufficientBalance = 'too_expensive';

    public function getLabel(): string
    {
        return __('downloads.'.$this->value);
    }
}
