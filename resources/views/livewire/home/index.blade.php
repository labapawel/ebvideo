<div class="space-y-12">
    @if ($isSearching)
        {{-- Wyniki wyszukiwania globalnego --}}
        <div>
            <div class="mb-6 flex items-center justify-between">
                <div>
                    <p class="eyebrow mb-1">{{ __('Wyniki wyszukiwania') }}</p>
                    <h1 class="text-heading-sm font-medium text-quartz">
                        „{{ $search }}”
                    </h1>
                    <p class="mt-1 text-body-sm text-mist">
                        {{ __('Znaleziono') }} {{ $searchResults->count() }} {{ trans_choice('film|filmy|filmów', $searchResults->count()) }}
                    </p>
                </div>

                <button
                    type="button"
                    wire:click="clearSearch"
                    class="pill-quiet !px-3.5 !py-1.5 !text-caption"
                >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                    {{ __('Wyczyść filtr') }}
                </button>
            </div>

            @if ($searchResults->isNotEmpty())
                <div class="grid grid-cols-1 gap-x-5 gap-y-8 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                    @foreach ($searchResults as $video)
                        <x-video-card :video="$video" />
                    @endforeach
                </div>
            @else
                <div class="rounded-card border border-dashed border-obsidian-edge bg-void/50 p-12 text-center">
                    <svg class="mx-auto h-10 w-10 text-ash" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                    </svg>
                    <h3 class="mt-3 text-body font-medium text-quartz">{{ __('Nie znaleziono filmów') }}</h3>
                    <p class="mt-1 text-body-sm text-ash">{{ __('Spróbuj wpisać inną frazę lub przejrzyj kategorie.') }}</p>
                </div>
            @endif
        </div>
    @else
        {{-- Sekcja "Kontynuuj oglądanie" --}}
        @if ($continueWatching->isNotEmpty())
            <section class="space-y-4">
                <div>
                    <p class="eyebrow mb-1">{{ __('Historia') }}</p>
                    <h2 class="text-heading-sm font-medium text-quartz">{{ __('Kontynuuj oglądanie') }}</h2>
                </div>

                <div class="grid grid-cols-1 gap-x-5 gap-y-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                    @foreach ($continueWatching as $history)
                        @if ($history->video)
                            <x-video-card :video="$history->video" :progress="$history->progress_seconds" />
                        @endif
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Sekcje kategorii --}}
        @if ($categorySections->isNotEmpty())
            <div class="space-y-14">
                @foreach ($categorySections as $section)
                    @php
                        $cat = $section['category'];
                        $videos = $section['videos'];
                    @endphp

                    <section class="space-y-4">
                        <div class="flex items-end justify-between border-b border-obsidian-edge/80 pb-3">
                            <div>
                                <p class="eyebrow mb-1">{{ __('Kategoria') }}</p>
                                <h2 class="text-heading-sm font-medium text-quartz">
                                    <a href="{{ route('categories.show', $cat) }}" class="transition hover:text-frosted-lilac">
                                        {{ $cat->name }}
                                    </a>
                                </h2>
                                @if ($cat->description)
                                    <p class="mt-1 text-caption text-ash">{{ $cat->description }}</p>
                                @endif
                            </div>

                            <a
                                href="{{ route('categories.show', $cat) }}"
                                class="group inline-flex items-center gap-1 text-caption font-medium text-mist transition hover:text-quartz"
                            >
                                <span>{{ __('Wszystkie') }}</span>
                                <svg class="h-3.5 w-3.5 transition group-hover:translate-x-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                                </svg>
                            </a>
                        </div>

                        @if ($videos->isNotEmpty())
                            <div class="grid grid-cols-1 gap-x-5 gap-y-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                                @foreach ($videos as $video)
                                    <x-video-card :video="$video" />
                                @endforeach
                            </div>
                        @else
                            <div class="rounded-card border border-dashed border-obsidian-edge bg-void/30 p-6 text-center text-body-sm text-ash">
                                {{ __('Brak filmów w tej kategorii.') }}
                            </div>
                        @endif
                    </section>
                @endforeach
            </div>
        @else
            <div class="rounded-card border border-dashed border-obsidian-edge bg-void/50 p-12 text-center">
                <svg class="mx-auto h-10 w-10 text-ash" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m15.75 10.5 4.72-4.72a.75.75 0 0 1 1.28.53v11.38a.75.75 0 0 1-1.28.53l-4.72-4.72M4.5 18.75h9a2.25 2.25 0 0 0 2.25-2.25v-9a2.25 2.25 0 0 0-2.25-2.25h-9A2.25 2.25 0 0 0 2.25 7.5v9a2.25 2.25 0 0 0 2.25 2.25Z" />
                </svg>
                <h3 class="mt-3 text-body font-medium text-quartz">{{ __('Brak dostępnych kategorii i filmów') }}</h3>
                <p class="mt-1 text-body-sm text-ash">{{ __('Gdy pojawią się nowe treści, zobaczysz je w tym miejscu.') }}</p>
            </div>
        @endif
    @endif
</div>
