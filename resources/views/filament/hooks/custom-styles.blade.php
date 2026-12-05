@php
    $fontUrl = config('parsian_branding.typography.font_url');
    $fontFamily = config('parsian_branding.typography.font_family', 'Vazirmatn');
    $loginBgUrl = \App\Support\Branding\PanelBranding::loginBackgroundUrl();
@endphp

@if (is_string($fontUrl) && $fontUrl !== '')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="{{ $fontUrl }}" rel="stylesheet">
@endif

<style>
    :root {
        --font-sans: '{{ $fontFamily }}', ui-sans-serif, system-ui, -apple-system, sans-serif;
    }

    body,
    .fi-body {
        font-family: var(--font-sans);
    }

    @if ($loginBgUrl)
        .fi-simple-layout {
            position: relative;
            background-color: #14181d;
            background-image:
                radial-gradient(circle at center, rgba(15, 23, 42, 0.20) 0%, rgba(10, 14, 19, 0.56) 100%),
                url('{{ e($loginBgUrl) }}');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            background-attachment: fixed;
            padding-inline: 1rem;
        }

        .fi-simple-main {
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            background-color: rgba(255, 255, 255, 0.94);
            box-shadow: 0 24px 60px -12px rgba(0, 0, 0, 0.55), 0 0 0 1px rgba(255, 255, 255, 0.14);
            border-radius: 1.25rem;
        }

        .dark .fi-simple-main {
            background-color: rgba(17, 24, 39, 0.88);
            box-shadow: 0 24px 60px -12px rgba(0, 0, 0, 0.72), 0 0 0 1px rgba(217, 119, 6, 0.24);
        }
    @endif
</style>
