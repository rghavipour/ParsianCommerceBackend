<?php

namespace App\Support\Text;

class PersianNormalizer
{
    /**
     * Normalize Persian/Arabic digits, Arabic letter variants, and whitespace.
     */
    public static function normalize(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $replaced = strtr($value, [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            'ي' => 'ی',
            'ى' => 'ی',
            'ك' => 'ک',
            "\u{200C}" => ' ',
        ]);

        $collapsed = preg_replace('/\s+/u', ' ', trim($replaced));

        return $collapsed === '' ? null : $collapsed;
    }

    /**
     * Normalize Iranian mobile numbers to 09xxxxxxxxx format.
     */
    public static function normalizeMobile(?string $mobile): ?string
    {
        $normalized = self::normalize($mobile);

        if ($normalized === null) {
            return null;
        }

        $digitsOnly = preg_replace('/[\s\-\(\)]+/', '', $normalized) ?? '';

        if (str_starts_with($digitsOnly, '+98')) {
            $digitsOnly = '0'.substr($digitsOnly, 3);
        } elseif (str_starts_with($digitsOnly, '0098')) {
            $digitsOnly = '0'.substr($digitsOnly, 4);
        } elseif (strlen($digitsOnly) === 12 && str_starts_with($digitsOnly, '989')) {
            $digitsOnly = '0'.substr($digitsOnly, 2);
        } elseif (strlen($digitsOnly) === 10 && str_starts_with($digitsOnly, '9')) {
            $digitsOnly = '0'.$digitsOnly;
        }

        return $digitsOnly;
    }
}
