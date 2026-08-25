<div class="space-y-8">
    {{-- Nagłówek kategorii --}}
    <div class="flex flex-col gap-4 rounded-card border border-sapphire/40 bg-deep-sea p-6 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="eyebrow mb-1">{{ __('Kategoria') }}</p>
            <h1 class="text-heading font-medium text-quartz">
                {{ $category->name }}
            </h1>
            @if ($category->description)
                <p class="mt-2 max-w-prose text-body-sm text-ash">
                    {{ $category->description }}
                </p>
            @endif
        </div>

        {{-- Przełącznik sortowania w formie pigułek --}}
        <div class="inline-flex items-center gap-1 rounded-pill border border-obsidian-edge bg-void p-1 self-start sm:self-auto">
            <button
                type="button"
                wire:click="setSort('latest')"
                class="rounded-pill px-4 py-1.5 text-body-sm font-medium transition {{ $sort === 'latest' ? 'bg-cobalt text-quartz' : 'text-ash hover:text-quartz' }}"
            >
                {{ __('Najnowsze') }}
            </button>
            <button
                type="button"
                wire:click="setSort('popular')"
                class="rounded-pill px-4 py-1.5 text-body-sm font-medium transition {{ $sort === 'popular' ? 'bg-cobalt text-quartz' : 'text-ash hover:text-quartz' }}"
            >
                {{ __('Najpopularniejsze') }}
            </button>
        </div>
    </div>

    {{-- Pasek filtrowania i wyszukiwania w kategorii --}}
    <div class="rounded-card border border-obsidian-edge bg-void/50 p-3 sm:p-4">
        <form wire:submit="handleSearch" class="flex flex-col gap-3 sm:flex-row sm:items-center">
            <div class="relative flex-1">
                <input
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="{{ __('Szukaj filmów w kategorii :category...', ['category' => $category->name]) }}"
                    class="w-full rounded-pill border border-obsidian-edge bg-void py-2 pl-10 pr-10 text-body-sm text-quartz placeholder-ash transition focus:border-signal-blue focus:outline-none focus:ring-1 focus:ring-signal-blue"
                />
                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-ash">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                    </svg>
                </div>
                @if ($search !== '')
                    <button
                        type="button"
                        wire:click="clearSearch"
                        class="absolute inset-y-0 right-0 flex items-center pr-3 text-ash hover:text-quartz"
                        aria-label="{{ __('Wyczyść') }}"
                    >
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                @endif
            </div>

            <div class="flex items-center gap-2">
                <select
                    wire:model.live="scope"
                    class="rounded-pill border border-obsidian-edge bg-void px-4 py-2 text-body-sm font-medium text-mist transition focus:border-signal-blue focus:outline-none focus:ring-1 focus:ring-signal-blue"
                >
                    <option value="category">{{ __('W tej kategorii') }}</option>
                    <option value="global">{{ __('W całym serwisie') }}</option>
                </select>

                @if ($scope === 'global')
                    <button
                        type="submit"
                        class="pill-solid !px-4 !py-2 !text-body-sm"
                    >
                        {{ __('Szukaj') }}
                    </button>
                @endif
            </div>
        </form>
    </div>

    {{-- Lista filmów --}}
    @if ($videos->isNotEmpty())
        <div class="grid grid-cols-1 gap-x-5 gap-y-8 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            @foreach ($videos as $video)
                <x-video-card :video="$video" />
            @endforeach
        </div>

        {{-- Paginacja --}}
        <div class="mt-10">
            {{ $videos->links() }}
        </div>
    @else
        <div class="rounded-card border border-dashed border-obsidian-edge bg-void/50 p-12 text-center">
            <svg class="mx-auto h-10 w-10 text-ash" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="m15.75 10.5 4.72-4.72a.75.75 0 0 1 1.28.53v11.38a.75.75 0 0 1-1.28.53l-4.72-4.72M4.5 18.75h9a2.25 2.25 0 0 0 2.25-2.25v-9a2.25 2.25 0 0 0-2.25-2.25h-9A2.25 2.25 0 0 0 2.25 7.5v9a2.25 2.25 0 0 0 2.25 2.25Z" />
            </svg>
            <h3 class="mt-3 text-body font-medium text-quartz">{{ __('Brak filmów w tej kategorii') }}</h3>
            <p class="mt-1 text-body-sm text-ash">
                @if ($search !== '')
                    {{ __('Nie znaleziono filmów pasujących do frazy „:search”.', ['search' => $search]) }}
                @else
                    {{ __('W tej kategorii nie ma jeszcze żadnych dostępnych filmów.') }}
                @endif
            </p>
        </div>
    @endif
</div>
