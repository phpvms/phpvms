<?php

declare(strict_types=1);

namespace App\Traits;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Override;

trait SerializesDates
{
    /** Same text as Laravel's default, without Carbon's isoFormat(): it is slow on long lists. */
    #[Override]
    protected function serializeDate(DateTimeInterface $date): string
    {
        return DateTimeImmutable::createFromInterface($date)
            ->setTimezone(new DateTimeZone('UTC'))
            ->format('Y-m-d\TH:i:s.u\Z');
    }
}
