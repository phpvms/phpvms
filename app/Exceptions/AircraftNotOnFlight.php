<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Models\Aircraft;
use App\Models\User;

class AircraftNotOnFlight extends AbstractHttpException
{
    public function __construct(
        private readonly User $user,
        private readonly Aircraft $aircraft
    ) {
        parent::__construct(
            400,
            __('pireps.aircraft_not_on_flight')
        );
    }

    /**
     * Return the RFC 7807 error type (without the URL root)
     */
    public function getErrorType(): string
    {
        return 'aircraft-not-on-flight';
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
            'aircraft_id' => $this->aircraft->id,
            'user_id'     => $this->user->id,
        ];
    }
}
