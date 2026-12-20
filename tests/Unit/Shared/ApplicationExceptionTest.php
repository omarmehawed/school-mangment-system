<?php

declare(strict_types=1);

use App\Shared\Exceptions\BusinessRuleViolationException;
use App\Shared\Exceptions\ExternalIntegrationException;
use App\Shared\Exceptions\InvalidOperationException;

test('shared exception classes expose expected status codes and error codes', function (): void {
    $rule = new BusinessRuleViolationException('Rule broken', context: ['field' => 'code']);
    expect($rule->statusCode())->toBe(422)
        ->and($rule->errorCode())->toBe('BUSINESS_RULE_VIOLATION')
        ->and($rule->context())->toBe(['field' => 'code']);

    $invalid = new InvalidOperationException('Invalid state');
    expect($invalid->statusCode())->toBe(409)
        ->and($invalid->errorCode())->toBe('INVALID_OPERATION');

    $integration = new ExternalIntegrationException('Upstream timeout');
    expect($integration->statusCode())->toBe(502)
        ->and($integration->errorCode())->toBe('EXTERNAL_INTEGRATION_FAILURE');
});
