<?php

declare(strict_types=1);

namespace Fenixthelord\FacebookAutomation\Exceptions;

use RuntimeException;
use Throwable;

final class FacebookAnalyticsGraphException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $httpStatus = 0,
        public readonly ?int $graphCode = null,
        public readonly ?int $graphSubcode = null,
        public readonly bool $retryable = false,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $graphCode ?? 0, $previous);
    }
}
