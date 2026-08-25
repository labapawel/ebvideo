<div
    x-data="{
        open: false,
        close() {
            this.open = false;
        }
    }"
    @click.outside="close()"
    @keydown.escape.window="close()"
    class="relative w-full"
>
    <form wire:submit="submit" class="relative">
        <div class="relative flex items-center">
            <input
                type="search"
                wire:model.live.debounce.300ms="query"
                @focus="open = true"
                @input="open = true"
                placeholder="{{ __('Szukaj filmów...') }}"
                class="w-full rounded-pill border border-obsidian-edge bg-void/90 py-2 pl-10 pr-10 text-body-sm text-quartz placeholder-ash transition focus:border-signal-blue focus:bg-void focus:outline-none focus:ring-1 focus:ring-signal-blue"
                autocomplete="off"
            />

            {{-- Ikona lupy --}}
            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-ash">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                </svg>
            </div>

            {{-- Przycisk czyszczenia --}}
            @if ($query !== '')
                <button
                    type="button"
                    wire:click="clear"
                    class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-ash hover:text-quartz"
                    aria-label="{{ __('Wyczyść') }}"
                >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            @endif
        </div>
    </form>

    {{-- Dropdown z podpowiedziami --}}
    @if (trim($query) !== '')
        <div
            x-show="open"
            x-cloak
            x-transition:enter="transition ease-out duration-100"
            x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100"
            x-transition:leave="transition ease-in duration-75"
            x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-95"
            class="absolute left-0 right-0 top-full z-50 mt-2 overflow-hidden rounded-card border border-sapphire/40 bg-deep-sea shadow-2xl backdrop-blur"
        >
            @if ($results->isNotEmpty())
                <div class="py-2">
                    <p class="eyebrow px-4 py-1.5">{{ __('Podpowiedzi') }}</p>

                    <ul class="mt-1 divide-y divide-obsidian-edge/50">
                        @foreach ($results as $video)
                            <li>
                                <a
                                    href="{{ route('videos.show', $video) }}"
                                    class="flex items-center gap-3 px-4 py-2.5 transition hover:bg-cobalt"
                                >
                                    {{-- Miniatura --}}
                                    <div class="relative aspect-video w-16 shrink-0 overflow-hidden rounded-[6px] border border-obsidian-edge bg-void">
                                        @if ($video->thumbnailUrl())
                                            <img src="{{ $video->thumbnailUrl() }}" alt="" class="h-full w-full object-cover" />
                                        @else
                                            <div class="grid h-full w-full place-items-center text-ash">
                                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="m15.75 10.5 4.72-4.72a.75.75 0 0 1 1.28.53v11.38a.75.75 0 0 1-1.28.53l-4.72-4.72M4.5 18.75h9a2.25 2.25 0 0 0 2.25-2.25v-9a2.25 2.25 0 0 0-2.25-2.25h-9A2.25 2.25 0 0 0 2.25 7.5v9a2.25 2.25 0 0 0 2.25 2.25Z" />
                                                </svg>
                                            </div>
                                        @endif
                                        @if ($video->duration_seconds > 0)
                                            <span class="absolute bottom-0.5 right-0.5 rounded bg-ink/80 px-1 font-mono text-[9px] font-medium text-quartz">
                                                {{ $video->durationForHumans() }}
                                            </span>
                                        @endif
                                    </div>

                                    {{-- Tytuł i autor --}}
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-body-sm font-medium text-quartz">
                                            {{ $video->title }}
                                        </p>
                                        <p class="truncate text-caption text-mist">
                                            {{ $video->user?->name ?? __('Anonim') }}
                                            @if ($video->category)
                                                <span class="text-ash">• {{ $video->category->name }}</span>
                                            @endif
                                        </p>
                                    </div>

                                    <svg class="h-4 w-4 shrink-0 text-ash" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                                    </svg>
                                </a>
                            </li>
                        @endforeach
                    </ul>

                    <div class="mt-1 border-t border-obsidian-edge px-3 pt-2">
                        <button
                            type="button"
                            wire:click="submit"
                            class="pill-quiet flex w-full items-center justify-center !py-2 !text-caption"
                        >
                            {{ __('Zobacz wszystkie wyniki dla „:query”', ['query' => $query]) }}
                        </button>
                    </div>
                </div>
            @else
                <div class="p-4 text-center text-body-sm text-ash">
                    {{ __('Brak wyników dla „:query”', ['query' => $query]) }}
                </div>
            @endif
        </div>
    @endif
</div>
