<?php

declare(strict_types=1);

namespace App\Exceptions\Converters;

use App\Exceptions\AbstractHttpException;
use Throwable;

class GenericExceptionAbstract extends AbstractHttpException
{
    public function __construct(private readonly Throwable $exception)
    {
        parent::__construct(
            503,
            // Unexpected errors show their own text only with debug on
            config('app.debug') ? $this->exception->getMessage() : 'Internal server error'
        );
    }

    /**
     * Return the RFC 7807 error type (without the URL root)
     */
    public function getErrorType(): string
    {
        return 'internal-error';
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
        $metadata = [];
        $metadata['original_exception'] = $this->exception::class;

        // Only add trace if in dev
        if (config('app.env') === 'dev') {
            $metadata['trace'] = $this->exception->getTrace()[0];
        }

        return $metadata;
    }
}
