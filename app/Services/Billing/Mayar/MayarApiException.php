<?php

namespace App\Services\Billing\Mayar;

use RuntimeException;

class MayarApiException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $statusCode,
        public readonly ?int $retryAfterSeconds = null,
        public readonly bool $duplicateCreate = false,
    ) {
        parent::__construct($message, $statusCode);
    }

    public function isRateLimited(): bool
    {
        return $this->statusCode === 429;
    }
}
