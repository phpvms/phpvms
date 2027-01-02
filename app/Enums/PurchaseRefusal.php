<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Why a pilot could not buy something.
 */
enum PurchaseRefusal
{
    /** Gone, free, or no longer for sale */
    case Unavailable;

    /** Not the price the pilot confirmed */
    case PriceChanged;

    case InsufficientBalance;
}
