<?php

namespace App\Support\Branding;

use Filament\Support\Colors\Color;
use Illuminate\Contracts\View\View;

class PanelBranding
{
    /**
     * Resolve Filament color map from parsian_branding config.
     *
     * @return array<string, array<int, string>>
     */
    public static function colors(): array
    {
        return [
            'primary' => self::resolveColor((string) config('parsian_branding.colors.primary', '#B45309'), Color::Amber),
            'gray' => self::resolveColor((string) config('parsian_branding.colors.gray', 'slate'), Color::Slate),
            'info' => self::resolveColor((string) config('parsian_branding.colors.info', 'sky'), Color::Sky),
            'success' => self::resolveColor((string) config('parsian_branding.colors.success', 'emerald'), Color::Emerald),
            'warning' => self::resolveColor((string) config('parsian_branding.colors.warning', 'amber'), Color::Amber),
            'danger' => self::resolveColor((string) config('parsian_branding.colors.danger', 'rose'), Color::Rose),
        ];
    }

    /**
     * @param  array<int, string>  $fallback
     * @return array<int, string>
     */
    public static function resolveColor(string $value, array $fallback): array
    {
        $trimmed = trim($value);

        if ($trimmed === '') {
            return $fallback;
        }

        if (str_starts_with($trimmed, '#')) {
            return Color::hex($trimmed);
        }

        $presets = Color::all();
        $key = strtolower($trimmed);

        return $presets[$key] ?? $fallback;
    }

    public static function brandName(): string
    {
        $configured = config('parsian_branding.name');

        if (is_string($configured) && trim($configured) !== '') {
            return $configured;
        }

        return (string) __('admin.brand.name');
    }

    public static function tagline(): string
    {
        $configured = config('parsian_branding.tagline');

        if (is_string($configured) && trim($configured) !== '') {
            return $configured;
        }

        return (string) __('admin.brand.tagline');
    }

    public static function lightLogoUrl(): ?string
    {
        return self::assetUrl(config('parsian_branding.logo.light'));
    }

    public static function darkLogoUrl(): ?string
    {
        return self::assetUrl(config('parsian_branding.logo.dark'))
            ?? self::lightLogoUrl();
    }

    public static function faviconUrl(): ?string
    {
        return self::assetUrl(config('parsian_branding.favicon'));
    }

    public static function loginBackgroundUrl(): ?string
    {
        return self::assetUrl(config('parsian_branding.login.background'));
    }

    public static function defaultMarkUrl(): string
    {
        $path = (string) config('parsian_branding.logo.default_mark', 'images/brand/parsian-mark.svg');

        return asset($path);
    }

    public static function brandView(string $mode = 'light'): View
    {
        $logoUrl = $mode === 'dark'
            ? self::darkLogoUrl()
            : self::lightLogoUrl();

        return view('filament.components.brand-logo', [
            'brandName' => self::brandName(),
            'tagline' => self::tagline(),
            'logoUrl' => $logoUrl,
            'defaultMark' => self::defaultMarkUrl(),
            'height' => (string) config('parsian_branding.logo.height', '2.5rem'),
        ]);
    }

    private static function assetUrl(mixed $path): ?string
    {
        if (! is_string($path) || trim($path) === '') {
            return null;
        }

        $trimmed = trim($path);

        if (str_starts_with($trimmed, 'http://') || str_starts_with($trimmed, 'https://')) {
            return $trimmed;
        }

        return asset(ltrim($trimmed, '/'));
    }
}
