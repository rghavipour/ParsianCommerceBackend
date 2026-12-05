<?php

namespace Tests\Unit;

use App\Support\Branding\PanelBranding;
use App\Support\Dates\JalaliDate;
use Filament\Support\Colors\Color;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class JalaliDateAndBrandingTest extends TestCase
{
    public function test_jalali_date_formats_timestamps_in_asia_tehran_and_handles_null(): void
    {
        $this->assertNull(JalaliDate::formatDateTime(null));
        $this->assertNull(JalaliDate::formatDateTime(''));
        $this->assertNull(JalaliDate::formatDate(null));

        // 2024-03-20 20:30:00 UTC == 2024-03-21 00:00:00 Asia/Tehran == 1403/01/02 00:00 Jalali
        $utcMidnightTehran = Carbon::create(2024, 3, 20, 20, 30, 0, 'UTC');
        $formattedDateTime = JalaliDate::formatDateTime($utcMidnightTehran);
        $formattedDate = JalaliDate::formatDate($utcMidnightTehran);

        $this->assertNotNull($formattedDateTime);
        $this->assertNotNull($formattedDate);
        $this->assertStringNotContainsString('2024', $formattedDateTime);
        $this->assertMatchesRegularExpression('/^[0-9۰-۹]{4}\/[0-9۰-۹]{2}\/[0-9۰-۹]{2} [0-9۰-۹]{2}:[0-9۰-۹]{2}$/u', $formattedDateTime);
        $this->assertMatchesRegularExpression('/^[0-9۰-۹]{4}\/[0-9۰-۹]{2}\/[0-9۰-۹]{2}$/u', $formattedDate);
    }

    public function test_panel_branding_resolves_hex_colors_presets_and_logo_overrides(): void
    {
        $this->assertSame(Color::hex('#0F4C81'), PanelBranding::resolveColor('#0F4C81', Color::Amber));
        $this->assertSame(Color::Indigo, PanelBranding::resolveColor('indigo', Color::Amber));
        $this->assertSame(Color::Amber, PanelBranding::resolveColor('nonexistent-palette', Color::Amber));
        $this->assertSame(Color::Amber, PanelBranding::resolveColor('   ', Color::Amber));

        config([
            'parsian_branding.name' => 'Parsian Industrial Custom',
            'parsian_branding.tagline' => 'Custom B2B Tagline',
            'parsian_branding.logo.light' => 'images/brand/custom-light.svg',
            'parsian_branding.logo.dark' => 'https://cdn.example.com/custom-dark.svg',
            'parsian_branding.favicon' => 'images/brand/custom-fav.ico',
            'parsian_branding.login.background' => 'images/brand/custom-login-bg.jpg',
            'parsian_branding.colors.primary' => '#1D4ED8',
            'parsian_branding.colors.gray' => 'zinc',
        ]);

        $colors = PanelBranding::colors();

        $this->assertSame(Color::hex('#1D4ED8'), $colors['primary']);
        $this->assertSame(Color::Zinc, $colors['gray']);
        $this->assertSame('Parsian Industrial Custom', PanelBranding::brandName());
        $this->assertSame('Custom B2B Tagline', PanelBranding::tagline());
        $this->assertSame(asset('images/brand/custom-light.svg'), PanelBranding::lightLogoUrl());
        $this->assertSame('https://cdn.example.com/custom-dark.svg', PanelBranding::darkLogoUrl());
        $this->assertSame(asset('images/brand/custom-fav.ico'), PanelBranding::faviconUrl());
        $this->assertSame(asset('images/brand/custom-login-bg.jpg'), PanelBranding::loginBackgroundUrl());
    }
}
