<?php

declare(strict_types=1);

namespace App\Shared\Exceptions;

use Throwable;

class InvalidOperationException extends ApplicationException
{
    /**
     * @param  array<string, mixed>  $context
     */
    public function __construct(
        string $message,
        string $errorCode = 'INVALID_OPERATION',
        array $context = [],
        ?Throwable $previous = null,
    ) {
        parent::__construct(
            message: $message,
            errorCode: $errorCode,
            statusCode: 409,
            context: $context,
            previous: $previous,
        );
    }
}
