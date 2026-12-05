<?php

return [
    'otp' => [
        'length' => (int) env('PARSIAN_OTP_LENGTH', 6),
        'ttl_seconds' => (int) env('PARSIAN_OTP_TTL_SECONDS', 120),
        'resend_after_seconds' => (int) env('PARSIAN_OTP_RESEND_AFTER_SECONDS', 60),
        'max_attempts' => (int) env('PARSIAN_OTP_MAX_ATTEMPTS', 5),
        'max_per_minute' => (int) env('PARSIAN_OTP_PER_MINUTE', 1),
        'max_per_hour_mobile' => (int) env('PARSIAN_OTP_PER_HOUR_MOBILE', 5),
        'max_per_hour_ip' => (int) env('PARSIAN_OTP_PER_HOUR_IP', 20),
    ],

    'tokens' => [
        'customer_ttl_days' => (int) env('PARSIAN_CUSTOMER_TOKEN_TTL_DAYS', 30),
        'staff_inactivity_hours' => (int) env('PARSIAN_STAFF_INACTIVITY_HOURS', 8),
    ],

    'pagination' => [
        'default_per_page' => (int) env('PARSIAN_DEFAULT_PER_PAGE', 15),
        'max_per_page' => (int) env('PARSIAN_MAX_PER_PAGE', 100),
    ],

    'catalog' => [
        'cache_ttl_seconds' => (int) env('PARSIAN_CATALOG_CACHE_TTL', 3600),
    ],

    'cart' => [
        'guest_ttl_days' => (int) env('PARSIAN_CART_GUEST_TTL_DAYS', 30),
    ],

    'sms' => [
        'driver' => env('SMS_DRIVER', 'log'),
    ],
];
