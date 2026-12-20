<?php

declare(strict_types=1);

namespace App\Shared\Exceptions;

use Throwable;

class ExternalIntegrationException extends ApplicationException
{
    /**
     * @param  array<string, mixed>  $context
     */
    public function __construct(
        string $message,
        string $errorCode = 'EXTERNAL_INTEGRATION_FAILURE',
        array $context = [],
        ?Throwable $previous = null,
    ) {
        parent::__construct(
            message: $message,
            errorCode: $errorCode,
            statusCode: 502,
            context: $context,
            previous: $previous,
        );
    }
}
