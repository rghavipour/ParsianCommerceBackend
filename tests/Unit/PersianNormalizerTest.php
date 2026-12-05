<?php

namespace Tests\Unit;

use App\Support\Text\PersianNormalizer;
use PHPUnit\Framework\TestCase;

class PersianNormalizerTest extends TestCase
{
    public function test_it_normalizes_persian_and_arabic_digits_and_letters(): void
    {
        $input = '  پيچ   شماره  ۴۰۱۸  و كد  ١٢٣  ';

        $this->assertSame('پیچ شماره 4018 و کد 123', PersianNormalizer::normalize($input));
    }

    public function test_it_normalizes_iranian_mobile_variants(): void
    {
        $this->assertSame('09123456789', PersianNormalizer::normalizeMobile('۰۹۱۲۳۴۵۶۷۸۹'));
        $this->assertSame('09123456789', PersianNormalizer::normalizeMobile('+98 912-345-6789'));
        $this->assertSame('09123456789', PersianNormalizer::normalizeMobile('00989123456789'));
        $this->assertSame('09123456789', PersianNormalizer::normalizeMobile('989123456789'));
        $this->assertSame('09123456789', PersianNormalizer::normalizeMobile('9123456789'));
    }
}
