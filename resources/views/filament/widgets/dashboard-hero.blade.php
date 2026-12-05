<x-filament-widgets::widget class="parsian-hero-widget">
    <section class="parsian-hero">
        <div class="parsian-hero-pattern" aria-hidden="true"></div>

        <div class="parsian-hero-body">
            <div class="parsian-hero-text">
                <span class="parsian-hero-eyebrow">
                    <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedCalendarDays" class="parsian-hero-eyebrow-icon" />
                    {{ $today }}
                </span>

                <h2 class="parsian-hero-title">
                    {{ $headline }}
                </h2>

                <p class="parsian-hero-subtitle">
                    {{ __('admin.dashboard.hero_subtitle') }}
                    @if ($role !== '')
                        <span class="parsian-hero-role">{{ $role }}</span>
                    @endif
                </p>
            </div>

            @if (count($actions) > 0)
                <div class="parsian-hero-actions">
                    @foreach ($actions as $action)
                        <x-filament::button
                            tag="a"
                            :href="$action['url']"
                            :icon="$action['icon']"
                            :color="$action['primary'] ? 'primary' : 'gray'"
                            :outlined="! $action['primary']"
                            size="md"
                            class="parsian-hero-action"
                        >
                            {{ $action['label'] }}
                        </x-filament::button>
                    @endforeach
                </div>
            @endif
        </div>
    </section>
</x-filament-widgets::widget>
