<?php

declare(strict_types=1);

namespace App\Features\AircraftHolds\Exceptions;

use App\Exceptions\AbstractHttpException;
use App\Models\Aircraft;

/**
 * Thrown when an aircraft is held by someone else.
 */
class AircraftAlreadyHeld extends AbstractHttpException
{
    public function __construct(
        protected readonly Aircraft $aircraft,
        string $message = '',
    ) {
        parent::__construct(
            409,
            $message !== '' ? $message : $this->heldMessage($aircraft),
        );
    }

    private function heldMessage(Aircraft $aircraft): string
    {
        $holder = $aircraft->holdLabel();

        return $holder === null
            ? __('aircraft.held_by_another')
            : __('aircraft.held_by_holder', ['holder' => $holder]);
    }

    /**
     * Return the RFC 7807 error type (without the URL root)
     */
    public function getErrorType(): string
    {
        return 'aircraft-held';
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
     *
     * @return array{aircraft_id: int}
     */
    public function getErrorMetadata(): array
    {
        return [
            'aircraft_id' => $this->aircraft->id,
        ];
    }
}
