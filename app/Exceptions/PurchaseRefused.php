<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\PurchaseRefusal;
use RuntimeException;

class PurchaseRefused extends RuntimeException
{
    public function __construct(public readonly PurchaseRefusal $reason)
    {
        parent::__construct('Purchase refused: '.$reason->name);
    }
}
