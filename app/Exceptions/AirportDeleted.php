<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Models\Airport;

class AirportDeleted extends AbstractHttpException
{
    public function __construct(
        private readonly Airport $airport
    ) {
        parent::__construct(
            409,
            __('airports.deleted', ['icao' => $airport->icao])
        );
    }

    /**
     * Return the RFC 7807 error type (without the URL root)
     */
    public function getErrorType(): string
    {
        return 'airport-deleted';
    }

    /**
     * Get the detailed error string
     */
    public function getErrorDetails(): string
    {
        return $this->getMessage();
    }

    /**
     * Return an array with the error details, merged with the RFC7807 response
     */
    public function getErrorMetadata(): array
    {
        return [
            'icao' => $this->airport->icao,
        ];
    }
}
