<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Parsian Admin Panel Visual Identity & Branding
    |--------------------------------------------------------------------------
    |
    | Override any value here or via .env once final client brand assets arrive.
    | Colors accept either hex codes (e.g. "#0F4C81") or Filament preset names
    | (e.g. "amber", "indigo", "blue", "emerald", "slate", "zinc").
    |
    */

    'name' => env('PARSIAN_BRAND_NAME'),
    'tagline' => env('PARSIAN_BRAND_TAGLINE'),

    'logo' => [
        'light' => env('PARSIAN_BRAND_LOGO'),
        'dark' => env('PARSIAN_BRAND_LOGO_DARK'),
        'height' => env('PARSIAN_BRAND_LOGO_HEIGHT', '2.25rem'),
        'default_mark' => 'images/brand/parsian-mark.svg',
    ],

    'favicon' => env('PARSIAN_BRAND_FAVICON', 'images/brand/parsian-mark.svg'),

    'login' => [
        'background' => env('PARSIAN_LOGIN_BG', 'images/brand/login-bg.jpg'),
    ],

    'colors' => [
        'primary' => env('PARSIAN_PRIMARY_COLOR', '#B45309'),
        'gray' => env('PARSIAN_GRAY_COLOR', 'slate'),
        'info' => env('PARSIAN_INFO_COLOR', 'sky'),
        'success' => env('PARSIAN_SUCCESS_COLOR', 'emerald'),
        'warning' => env('PARSIAN_WARNING_COLOR', 'amber'),
        'danger' => env('PARSIAN_DANGER_COLOR', 'rose'),
    ],

    'typography' => [
        'font_family' => env('PARSIAN_FONT_FAMILY', 'Vazirmatn'),
        'font_url' => env(
            'PARSIAN_FONT_URL',
            'https://fonts.googleapis.com/css2?family=Vazirmatn:wght@300;400;500;600;700;800&display=swap'
        ),
    ],
];
