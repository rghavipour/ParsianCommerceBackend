<?php

namespace App\Support\Dates;

use Carbon\CarbonInterface;
use DateTimeInterface;
use Illuminate\Support\Carbon;
use IntlDateFormatter;

class JalaliDate
{
    public static function formatDateTime(DateTimeInterface|string|null $value, string $pattern = 'yyyy/MM/dd HH:mm'): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $dateTime = $value instanceof DateTimeInterface
            ? $value
            : Carbon::parse($value);

        if (class_exists(IntlDateFormatter::class)) {
            $formatter = new IntlDateFormatter(
                'fa_IR@calendar=persian',
                IntlDateFormatter::SHORT,
                IntlDateFormatter::SHORT,
                'Asia/Tehran',
                IntlDateFormatter::TRADITIONAL,
                $pattern,
            );

            $formatted = $formatter->format($dateTime);

            if ($formatted !== false) {
                return $formatted;
            }
        }

        if ($dateTime instanceof CarbonInterface) {
            return $dateTime->copy()->timezone('Asia/Tehran')->format('Y/m/d H:i');
        }

        return $dateTime->format('Y/m/d H:i');
    }

    public static function formatDate(DateTimeInterface|string|null $value): ?string
    {
        return self::formatDateTime($value, 'yyyy/MM/dd');
    }
}
