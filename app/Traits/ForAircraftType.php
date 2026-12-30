<?php

declare(strict_types=1);

namespace App\Traits;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/** For the SimBrief tables, which are keyed by ICAO type code. */
trait ForAircraftType
{
    /**
     * The ICAO code in a subfleet's `type`, which is free text and often carries
     * a variant suffix ("B.738-WL"): its leading four alphanumerics.
     */
    public static function typeCode(?string $type): string
    {
        return substr((string) preg_replace('/[^A-Za-z0-9]/', '', (string) $type), 0, 4);
    }

    /** Rows for an aircraft type code. A blank type filters nothing. */
    #[Scope]
    protected function forType(Builder $query, ?string $type): Builder
    {
        $code = self::typeCode($type);

        if (blank($code)) {
            return $query;
        }

        return $query->where('icao', 'like', $code.'%');
    }
}
