<div class="mx-auto max-w-4xl space-y-8">
    <div class="flex flex-col gap-4 border-b border-obsidian-edge pb-6 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="eyebrow mb-1">{{ __('Zarządzanie playlistą') }}</p>
            <h1 class="text-heading font-medium text-quartz">{{ __('Edytuj playlistę') }}</h1>
            <p class="mt-1 text-body-sm text-ash">{{ __('Zmieniaj dane playlisty, dodawaj nowe filmy i ustalaj ich kolejność.') }}</p>
        </div>

        <div class="flex items-center gap-3">
            <a href="{{ route('playlists.show', $playlist) }}" class="pill-quiet">
                {{ __('Podgląd playlisty') }}
            </a>
            <button
                type="button"
                wire:click="deletePlaylist"
                wire:confirm="{{ __('Czy na pewno chcesz bezpowrotnie usunąć tę playlistę?') }}"
                class="pill-quiet !text-danger hover:!bg-danger/15"
            >
                {{ __('Usuń playlistę') }}
            </button>
        </div>
    </div>

    @if (session('status'))
        <div class="rounded-card border border-sapphire/50 bg-cobalt p-4 text-body-sm font-medium text-quartz">
            {{ session('status') }}
        </div>
    @endif

    @if (session('error'))
        <div class="rounded-card border border-danger/40 bg-danger/15 p-4 text-body-sm font-medium text-danger">
            {{ session('error') }}
        </div>
    @endif

    {{-- Formularz edycji danych playlisty --}}
    <form wire:submit="saveDetails" class="surface-card space-y-6 p-6 sm:p-8">
        <h2 class="text-body font-medium text-quartz">{{ __('Dane podstawowe') }}</h2>

        <div>
            <label for="title" class="mb-2 block text-body-sm font-medium text-quartz">{{ __('Tytuł playlisty') }} <span class="text-frosted-lilac">*</span></label>
            <input
                type="text"
                id="title"
                wire:model="title"
                class="field @error('title') border-danger/40 @enderror"
            >
            @error('title')
                <p class="mt-1.5 text-caption text-danger">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="description" class="mb-2 block text-body-sm font-medium text-quartz">{{ __('Opis') }}</label>
            <textarea
                id="description"
                wire:model="description"
                rows="3"
                class="field @error('description') border-danger/40 @enderror"
            ></textarea>
            @error('description')
                <p class="mt-1.5 text-caption text-danger">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="visibility" class="mb-2 block text-body-sm font-medium text-quartz">{{ __('Widoczność') }}</label>
            <select
                id="visibility"
                wire:model="visibility"
                class="field bg-ink @error('visibility') border-danger/40 @enderror"
            >
                <option value="public">{{ __('Publiczna (widoczna dla wszystkich)') }}</option>
                <option value="unlisted">{{ __('Niepubliczna (tylko link)') }}</option>
                <option value="private">{{ __('Prywatna (tylko dla Ciebie)') }}</option>
            </select>
            @error('visibility')
                <p class="mt-1.5 text-caption text-danger">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex justify-end">
            <button type="submit" class="pill-solid">{{ __('Zapisz zmiany') }}</button>
        </div>
    </form>

    {{-- Zarządzanie filmami na liście --}}
    <div class="surface-card space-y-6 p-6 sm:p-8">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-body font-medium text-quartz">{{ __('Filmy na liście (:count)', ['count' => $playlistVideos->count()]) }}</h2>
                <p class="mt-0.5 text-caption text-ash">{{ __('Użyj przycisków w górę / w dół, aby ustawić kolejność odtwarzania.') }}</p>
            </div>
        </div>

        {{-- Wyszukiwarka filmów do dodania --}}
        <div class="rounded-card border border-obsidian-edge bg-void/50 p-4 space-y-3">
            <label class="block text-body-sm font-medium text-quartz">{{ __('Dodaj film do playlisty') }}</label>
            <div class="relative">
                <input
                    type="text"
                    wire:model.live.debounce.300ms="videoSearch"
                    placeholder="{{ __('Wpisz tytuł filmu, aby wyszukać i dodać...') }}"
                    class="field"
                >
            </div>

            @if (trim($videoSearch) !== '')
                <div class="max-h-60 space-y-1.5 overflow-y-auto rounded-card border border-obsidian-edge bg-ink p-2">
                    @forelse ($searchedVideos as $searched)
                        <div class="flex items-center justify-between gap-3 rounded-pill p-2 transition hover:bg-cobalt">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="h-8 w-14 shrink-0 overflow-hidden rounded bg-void">
                                    @if ($searched->thumbnail_path)
                                        <img src="{{ $searched->thumbnailUrl() }}" alt="{{ $searched->title }}" class="h-full w-full object-cover">
                                    @endif
                                </div>
                                <div class="min-w-0">
                                    <p class="truncate text-body-sm text-quartz">{{ $searched->title }}</p>
                                    <p class="text-[11px] text-ash">{{ $searched->user->name }} • {{ $searched->durationForHumans() }}</p>
                                </div>
                            </div>
                            <button
                                type="button"
                                wire:click="addVideo({{ $searched->id }})"
                                class="pill-solid !px-3 !py-1 !text-caption shrink-0"
                            >
                                {{ __('Dodaj') }}
                            </button>
                        </div>
                    @empty
                        <p class="p-3 text-center text-caption text-ash">{{ __('Nie znaleziono dostępnych filmów o podanym tytule.') }}</p>
                    @endforelse
                </div>
            @endif
        </div>

        {{-- Lista aktualnych pozycji --}}
        @if ($playlistVideos->isNotEmpty())
            <div class="divide-y divide-obsidian-edge/50 rounded-card border border-obsidian-edge bg-void/30 overflow-hidden">
                @foreach ($playlistVideos as $index => $v)
                    <div class="flex items-center gap-4 p-3 transition hover:bg-cobalt/40">
                        {{-- Przyciski góra/dół --}}
                        <div class="flex flex-col gap-1 text-ash">
                            <button
                                type="button"
                                wire:click="moveUp({{ $v->pivot->id }})"
                                @disabled($index === 0)
                                class="rounded p-1 transition hover:bg-cobalt hover:text-quartz disabled:opacity-30 disabled:hover:bg-transparent disabled:hover:text-ash"
                                title="{{ __('Przesuń w górę') }}"
                            >
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 15l7-7 7 7"/></svg>
                            </button>
                            <button
                                type="button"
                                wire:click="moveDown({{ $v->pivot->id }})"
                                @disabled($index === $playlistVideos->count() - 1)
                                class="rounded p-1 transition hover:bg-cobalt hover:text-quartz disabled:opacity-30 disabled:hover:bg-transparent disabled:hover:text-ash"
                                title="{{ __('Przesuń w dół') }}"
                            >
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/></svg>
                            </button>
                        </div>

                        <span class="w-6 text-center font-mono text-caption text-ash">{{ $index + 1 }}</span>

                        <div class="relative aspect-video w-24 shrink-0 overflow-hidden rounded-card bg-ink">
                            @if ($v->thumbnail_path)
                                <img src="{{ $v->thumbnailUrl() }}" alt="{{ $v->title }}" class="h-full w-full object-cover">
                            @endif
                        </div>

                        <div class="min-w-0 flex-1">
                            <p class="line-clamp-1 text-body-sm font-medium text-quartz">{{ $v->title }}</p>
                            <p class="text-[11px] text-ash">{{ $v->user->name }} • {{ $v->durationForHumans() }}</p>
                        </div>

                        <button
                            type="button"
                            wire:click="removeVideo({{ $v->pivot->id }})"
                            wire:confirm="{{ __('Czy na pewno chcesz usunąć ten film z playlisty?') }}"
                            class="pill-quiet !p-2 text-ash transition hover:text-danger"
                            title="{{ __('Usuń z playlisty') }}"
                        >
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                @endforeach
            </div>
        @else
            <p class="py-6 text-center text-caption text-ash">{{ __('Playlista jest pusta. Użyj wyszukiwarki powyżej, aby dodać pierwsze filmy.') }}</p>
        @endif
    </div>
</div>
