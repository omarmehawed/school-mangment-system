<?php

declare(strict_types=1);

namespace App\Shared\Exceptions;

use Throwable;

class BusinessRuleViolationException extends ApplicationException
{
    /**
     * @param  array<string, mixed>  $context
     */
    public function __construct(
        string $message,
        string $errorCode = 'BUSINESS_RULE_VIOLATION',
        array $context = [],
        ?Throwable $previous = null,
    ) {
        parent::__construct(
            message: $message,
            errorCode: $errorCode,
            statusCode: 422,
            context: $context,
            previous: $previous,
        );
    }
}
