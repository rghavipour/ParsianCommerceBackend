<?php

return [
    'UNAUTHENTICATED' => 'Authentication is required or the provided token is invalid.',
    'FORBIDDEN' => 'You do not have permission to perform this action.',
    'NOT_FOUND' => 'The requested resource was not found.',
    'INVALID_STATE' => 'This action is not allowed in the current order state.',
    'STALE_STATE' => 'This record was modified concurrently; please reload and try again.',
    'RECEIPT_DUPLICATE' => 'This receipt or image has already been submitted.',
    'QUOTE_EXPIRED' => 'The quotation validity period has expired.',
    'VALIDATION_ERROR' => 'The submitted data is invalid.',
    'OTP_INVALID' => 'The provided verification code is invalid or no longer active.',
    'OTP_EXPIRED' => 'The verification code has expired.',
    'RATE_LIMITED' => 'Too many requests. Please wait before trying again.',
];
