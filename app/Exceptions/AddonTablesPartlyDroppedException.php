<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;
use Throwable;

/**
 * Thrown when dropping an addon's tables failed after at least one was dropped,
 * so the addon's data can no longer be kept whole.
 */
class AddonTablesPartlyDroppedException extends RuntimeException
{
    /**
     * @param non-empty-list<string> $dropped
     * @param list<string>           $notDropped
     */
    public function __construct(
        public readonly array $dropped,
        public readonly array $notDropped,
        Throwable $previous,
    ) {
        parent::__construct($previous->getMessage(), 0, $previous);
    }
}
