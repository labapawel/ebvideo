@php
    $currentLocale = app()->getLocale();
    $supportedLocales = config('locales.supported', []);
    $currentInfo = $supportedLocales[$currentLocale] ?? ($supportedLocales[config('app.fallback_locale', 'pl')] ?? [
        'name' => 'Polski',
        'native' => 'Polski',
        'country' => 'Polska',
        'flag' => '🇵🇱',
    ]);

    // Popularne / najczęstsze języki na górze dla szybkiego dostępu
    $popularCodes = ['pl', 'en', 'de', 'fr', 'es', 'it', 'uk'];
@endphp

<div
    x-data="{
        open: false,
        search: '',
        toggle() {
            this.open = ! this.open;
            if (this.open) {
                this.$nextTick(() => {
                    this.$refs.searchInput?.focus();
                });
            }
        },
        close() {
            this.open = false;
            this.search = '';
        }
    }"
    @click.outside="close()"
    @keydown.escape.window="close()"
    class="relative inline-block text-left"
>
    {{-- Przycisk otwierający selektor --}}
    <button
        type="button"
        @click="toggle()"
        class="inline-flex items-center gap-2 rounded-pill border border-sapphire/40 bg-cobalt/80 px-3 py-1.5 text-caption font-medium text-quartz shadow-sm transition hover:border-signal-blue hover:bg-cobalt focus:outline-none focus:ring-1 focus:ring-signal-blue"
        :aria-expanded="open.toString()"
        aria-haspopup="true"
        title="{{ __('Zmień język') }}"
    >
        <span class="text-base leading-none">{{ $currentInfo['flag'] ?? '🌐' }}</span>
        <span class="font-medium text-[12px] text-quartz hidden sm:inline">{{ $currentInfo['native'] }}</span>
        <span class="font-mono uppercase text-[10px] text-frosted-lilac bg-void px-1.5 py-0.5 rounded border border-obsidian-edge/80">{{ $currentLocale }}</span>
        <svg class="h-3.5 w-3.5 text-ash transition-transform duration-200" :class="open ? 'rotate-180 text-frosted-lilac' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
        </svg>
    </button>

    {{-- Dropdown / Popover z suwakiem i układem siatki (2 kolumny) --}}
    <div
        x-show="open"
        x-cloak
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100 scale-100 translate-y-0"
        x-transition:leave-end="opacity-0 scale-95 -translate-y-1"
        class="fixed inset-x-4 top-20 z-50 mx-auto max-w-lg origin-top rounded-card border border-sapphire/60 bg-deep-sea/95 p-0 shadow-[0_20px_50px_rgba(0,0,0,0.8)] backdrop-blur-xl sm:absolute sm:inset-auto sm:right-0 sm:top-full sm:mt-2 sm:w-[480px] overflow-hidden"
    >
        {{-- Nagłówek i wyszukiwarka --}}
        <div class="border-b border-obsidian-edge bg-void/70 p-3.5 space-y-3">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="text-base">🇪🇺</span>
                    <span class="text-caption font-medium uppercase tracking-wider text-frosted-lilac">{{ __('Wybierz język / kraj') }}</span>
                    <span class="rounded-pill bg-cobalt px-2 py-0.5 font-mono text-[10px] text-ash border border-obsidian-edge">
                        {{ count($supportedLocales) }}
                    </span>
                </div>
                <button
                    type="button"
                    @click="close()"
                    class="rounded-pill p-1 text-ash hover:bg-cobalt hover:text-quartz transition"
                    title="{{ __('Zamknij') }}"
                >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="relative">
                <input
                    x-ref="searchInput"
                    x-model="search"
                    type="text"
                    placeholder="{{ __('Szukaj języka lub kraju...') }}"
                    class="w-full rounded-card border border-obsidian-edge bg-ink py-2 pl-9 pr-8 text-[13px] text-quartz placeholder-ash transition focus:border-signal-blue focus:outline-none focus:ring-1 focus:ring-signal-blue"
                    @keydown.escape.stop="close()"
                >
                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-ash">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>
                <button
                    x-show="search.length > 0"
                    @click="search = ''; $refs.searchInput.focus()"
                    type="button"
                    class="absolute inset-y-0 right-0 flex items-center pr-3 text-ash hover:text-quartz"
                >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>

        {{-- Lista języków z suwakiem (scrollbar) oraz dwukolumnowym układem siatki --}}
        <div class="max-h-[60vh] sm:max-h-[380px] overflow-y-auto p-3 space-y-4 scrollbar-thin">
            {{-- Szybki wybór popularnych języków (gdy pole szukania jest puste) --}}
            <div x-show="!search" class="space-y-1.5">
                <p class="text-[11px] font-medium uppercase tracking-wider text-ash px-1">{{ __('Popularne') }}</p>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-1.5">
                    @foreach ($popularCodes as $popCode)
                        @if (isset($supportedLocales[$popCode]))
                            @php
                                $popData = $supportedLocales[$popCode];
                                $isPopActive = $popCode === $currentLocale;
                            @endphp
                            <a
                                href="{{ route('locale.switch', $popCode) }}"
                                class="flex items-center gap-2 rounded-card border px-2.5 py-1.5 text-[12px] transition {{ $isPopActive ? 'border-signal-blue/60 bg-signal-blue/15 text-quartz font-medium shadow-sm' : 'border-obsidian-edge/70 bg-void/60 text-mist hover:border-sapphire hover:bg-cobalt hover:text-quartz' }}"
                            >
                                <span class="text-base shrink-0 leading-none">{{ $popData['flag'] }}</span>
                                <span class="truncate font-medium">{{ $popData['native'] }}</span>
                            </a>
                        @endif
                    @endforeach
                </div>
            </div>

            {{-- Wszystkie języki w siatce 2-kolumnowej --}}
            <div class="space-y-1.5">
                <p x-show="!search" class="text-[11px] font-medium uppercase tracking-wider text-ash px-1 pt-1 border-t border-obsidian-edge/50">
                    {{ __('Wszystkie kraje i języki') }}
                </p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-1.5">
                    @foreach ($supportedLocales as $code => $data)
                        @php
                            $isActive = $code === $currentLocale;
                            $searchFilter = mb_strtolower($code.' '.$data['name'].' '.$data['native'].' '.($data['country'] ?? ''));
                        @endphp
                        <a
                            href="{{ route('locale.switch', $code) }}"
                            x-show="!search || '{{ $searchFilter }}'.includes(search.toLowerCase())"
                            class="flex items-center justify-between rounded-card border p-2 text-[12px] transition {{ $isActive ? 'border-signal-blue/70 bg-cobalt text-frosted-lilac font-semibold' : 'border-obsidian-edge/40 bg-void/40 text-mist hover:border-sapphire hover:bg-cobalt/70 hover:text-quartz' }}"
                        >
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="text-lg shrink-0 leading-none">{{ $data['flag'] }}</span>
                                <div class="min-w-0 text-left">
                                    <span class="block truncate font-medium leading-tight {{ $isActive ? 'text-quartz' : '' }}">{{ $data['native'] }}</span>
                                    <span class="block truncate text-[10px] text-ash leading-tight">{{ $data['name'] }} &bull; {{ $data['country'] }}</span>
                                </div>
                            </div>
                            @if ($isActive)
                                <span class="grid h-4 w-4 shrink-0 place-items-center rounded-pill bg-signal-blue text-quartz text-[10px] font-bold">✓</span>
                            @else
                                <span class="font-mono text-[9px] text-ash shrink-0 uppercase opacity-60">{{ $code }}</span>
                            @endif
                        </a>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Stopka z informacją --}}
        <div class="border-t border-obsidian-edge bg-void/90 px-3.5 py-2 flex items-center justify-between text-[11px] text-ash">
            <span>{{ __('Aktywny język:') }} <strong class="text-quartz font-medium">{{ $currentInfo['native'] }} ({{ $currentInfo['country'] }})</strong></span>
            <span class="font-mono uppercase text-frosted-lilac text-[10px]">{{ $currentLocale }}</span>
        </div>
    </div>
</div>
