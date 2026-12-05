<?php

namespace App\Enums;

enum ErrorCode: string
{
    case Unauthenticated = 'UNAUTHENTICATED';
    case Forbidden = 'FORBIDDEN';
    case NotFound = 'NOT_FOUND';
    case InvalidState = 'INVALID_STATE';
    case StaleState = 'STALE_STATE';
    case ReceiptDuplicate = 'RECEIPT_DUPLICATE';
    case QuoteExpired = 'QUOTE_EXPIRED';
    case ValidationError = 'VALIDATION_ERROR';
    case OtpInvalid = 'OTP_INVALID';
    case OtpExpired = 'OTP_EXPIRED';
    case RateLimited = 'RATE_LIMITED';

    public function httpStatus(): int
    {
        return match ($this) {
            self::Unauthenticated => 401,
            self::Forbidden => 403,
            self::NotFound => 404,
            self::InvalidState,
            self::StaleState,
            self::ReceiptDuplicate => 409,
            self::QuoteExpired => 410,
            self::ValidationError,
            self::OtpInvalid,
            self::OtpExpired => 422,
            self::RateLimited => 429,
        };
    }

    public function defaultMessage(): string
    {
        return (string) __('errors.'.$this->value);
    }
}
