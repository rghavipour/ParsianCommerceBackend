<div class="parsian-brand-wrapper">
    @if ($logoUrl)
        <img
            src="{{ $logoUrl }}"
            alt="{{ $brandName }}"
            style="height: {{ $height }}; width: auto; max-width: 180px; object-fit: contain;"
            class="parsian-brand-img"
        />
    @else
        <img
            src="{{ $defaultMark }}"
            alt="{{ $brandName }}"
            width="40"
            height="40"
            class="parsian-brand-mark"
        />
        <div class="parsian-brand-text">
            <span class="parsian-brand-title">{{ $brandName }}</span>
            @if ($tagline !== '')
                <span class="parsian-brand-subtitle">{{ $tagline }}</span>
            @endif
        </div>
    @endif
</div>
