<?php

namespace App\Exceptions;

use App\Enums\ErrorCode;
use RuntimeException;

class DomainException extends RuntimeException
{
    /**
     * @param  array<string, list<string>>  $fields
     * @param  array<string, string>  $headers
     */
    public function __construct(
        public readonly ErrorCode $errorCode,
        ?string $message = null,
        public readonly ?int $statusCode = null,
        public readonly array $fields = [],
        public readonly array $headers = [],
    ) {
        parent::__construct($message ?? $errorCode->defaultMessage());
    }

    public function httpStatus(): int
    {
        return $this->statusCode ?? $this->errorCode->httpStatus();
    }
}
