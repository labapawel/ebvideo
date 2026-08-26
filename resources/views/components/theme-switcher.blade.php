@php
    $themes = [
        'dark' => [
            'label' => __('Ciemny'),
            'icon' => '🌙',
            'desc' => __('Domyślny motyw kinowy'),
        ],
        'light' => [
            'label' => __('Jasny'),
            'icon' => '☀️',
            'desc' => __('Jasny motyw dzienny'),
        ],
        'high-contrast-dark' => [
            'label' => __('WCAG Ciemny'),
            'icon' => '⬛',
            'desc' => __('Wysoki kontrast AAA (ciemny)'),
        ],
        'high-contrast-light' => [
            'label' => __('WCAG Jasny'),
            'icon' => '⬜',
            'desc' => __('Wysoki kontrast AAA (jasny)'),
        ],
        'system' => [
            'label' => __('Systemowy'),
            'icon' => '💻',
            'desc' => __('Zgodnie z ustawieniami systemu'),
        ],
    ];
@endphp

<div
    x-data="{
        open: false,
        theme: 'dark',
        init() {
            try {
                this.theme = localStorage.getItem('mytube.theme') || 'system';
            } catch (e) {
                this.theme = 'system';
            }
        },
        setTheme(newTheme) {
            this.theme = newTheme;
            try {
                localStorage.setItem('mytube.theme', newTheme);
            } catch (e) {}

            if (newTheme === 'system') {
                const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
                document.documentElement.dataset.theme = prefersDark ? 'dark' : 'light';
            } else {
                document.documentElement.dataset.theme = newTheme;
            }
            this.open = false;
        },
        get activeIcon() {
            if (this.theme === 'light') return '☀️';
            if (this.theme === 'high-contrast-dark') return '⬛';
            if (this.theme === 'high-contrast-light') return '⬜';
            if (this.theme === 'system') {
                return (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) ? '🌙' : '☀️';
            }
            return '🌙';
        }
    }"
    @click.outside="open = false"
    @keydown.escape.window="open = false"
    class="relative inline-block text-left"
>
    {{-- Przycisk otwierający menu motywu --}}
    <button
        type="button"
        @click="open = ! open"
        class="inline-flex items-center gap-1.5 rounded-pill border border-sapphire/40 bg-cobalt/80 px-2.5 py-1.5 text-caption font-medium text-quartz shadow-sm transition hover:border-signal-blue hover:bg-cobalt focus:outline-none focus:ring-1 focus:ring-signal-blue"
        :aria-expanded="open.toString()"
        aria-haspopup="true"
        title="{{ __('Zmień motyw kolorystyczny (WCAG / Jasny / Ciemny)') }}"
        aria-label="{{ __('Zmień motyw kolorystyczny') }}"
    >
        <span class="text-sm leading-none" x-text="activeIcon">🌙</span>
        <svg class="h-3.5 w-3.5 text-ash transition-transform duration-200" :class="open ? 'rotate-180 text-frosted-lilac' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
        </svg>
    </button>

    {{-- Dropdown z wyborem motywów --}}
    <div
        x-show="open"
        x-cloak
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100 scale-100 translate-y-0"
        x-transition:leave-end="opacity-0 scale-95 -translate-y-1"
        class="absolute right-0 top-full z-50 mt-2 w-64 origin-top-right rounded-card border border-sapphire/60 bg-deep-sea/95 p-2 shadow-2xl backdrop-blur-xl"
        role="menu"
        aria-orientation="vertical"
    >
        <div class="px-2.5 py-1.5 text-caption font-semibold uppercase tracking-wider text-frosted-lilac border-b border-obsidian-edge mb-1">
            {{ __('Motyw i kontrast') }}
        </div>

        <div class="space-y-1">
            @foreach ($themes as $key => $t)
                <button
                    type="button"
                    @click="setTheme('{{ $key }}')"
                    class="flex w-full items-center justify-between rounded-card px-2.5 py-2 text-left text-[13px] transition"
                    :class="theme === '{{ $key }}' ? 'border border-signal-blue/60 bg-cobalt font-medium text-frosted-lilac' : 'text-ash hover:bg-cobalt/50 hover:text-quartz'"
                    role="menuitem"
                >
                    <div class="flex items-center gap-2.5">
                        <span class="text-base leading-none">{{ $t['icon'] }}</span>
                        <div>
                            <div class="leading-tight text-quartz">{{ $t['label'] }}</div>
                            <div class="text-[10px] text-ash/80 leading-tight mt-0.5">{{ $t['desc'] }}</div>
                        </div>
                    </div>
                    <span x-show="theme === '{{ $key }}'" class="text-signal-blue font-bold text-sm">✓</span>
                </button>
            @endforeach
        </div>
    </div>
</div>
