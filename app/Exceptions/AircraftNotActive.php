<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Models\Aircraft;

class AircraftNotActive extends AbstractHttpException
{
    public const string MESSAGE = 'The aircraft is not in service';

    public function __construct(
        private readonly Aircraft $aircraft
    ) {
        parent::__construct(
            400,
            static::MESSAGE
        );
    }

    public function getErrorType(): string
    {
        return 'aircraft-not-active';
    }

    public function getErrorDetails(): string
    {
        return $this->getMessage();
    }

    public function getErrorMetadata(): array
    {
        return [
            'aircraft_id' => $this->aircraft->id,
        ];
    }
}
