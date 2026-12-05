<?php

namespace Tests\Unit;

use App\Enums\ErrorCode;
use App\Exceptions\DomainException;
use Tests\TestCase;

class DomainExceptionTest extends TestCase
{
    public function test_it_uses_default_status_and_message_from_error_code(): void
    {
        $exception = new DomainException(ErrorCode::OtpInvalid);

        $this->assertSame(422, $exception->httpStatus());
        $this->assertSame(ErrorCode::OtpInvalid->defaultMessage(), $exception->getMessage());
    }

    public function test_it_allows_overriding_message_and_status_code(): void
    {
        $exception = new DomainException(ErrorCode::InvalidState, 'Custom error message', 409);

        $this->assertSame(409, $exception->httpStatus());
        $this->assertSame('Custom error message', $exception->getMessage());
    }
}
