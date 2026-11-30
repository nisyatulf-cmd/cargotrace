<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Thrown when a business rule or state-transition constraint is violated.
 */
class DomainRuleException extends RuntimeException
{
    public function __construct(string $message, public readonly int $statusCode = 422)
    {
        parent::__construct($message, $statusCode);
    }
}
