<div class="mx-auto max-w-3xl space-y-8">
    <div class="border-b border-obsidian-edge pb-6">
        <p class="eyebrow mb-1">{{ __('Kolekcje') }}</p>
        <h1 class="text-heading font-medium text-quartz">{{ __('Utwórz nową playlistę') }}</h1>
        <p class="mt-1 text-body-sm text-ash">{{ __('Stwórz własną listę filmów, którą możesz odtwarzać po kolei lub dzielić się z innymi.') }}</p>
    </div>

    <form wire:submit="save" class="space-y-6">
        <div class="surface-card space-y-6 p-6 sm:p-8">
            <div>
                <label for="title" class="mb-2 block text-body-sm font-medium text-quartz">{{ __('Tytuł playlisty') }} <span class="text-frosted-lilac">*</span></label>
                <input
                    type="text"
                    id="title"
                    wire:model="title"
                    placeholder="{{ __('np. Moje ulubione podcasty, Kurs Laravel...') }}"
                    class="field @error('title') border-danger/40 @enderror"
                >
                @error('title')
                    <p class="mt-1.5 text-caption text-danger">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="description" class="mb-2 block text-body-sm font-medium text-quartz">{{ __('Opis (opcjonalnie)') }}</label>
                <textarea
                    id="description"
                    wire:model="description"
                    rows="3"
                    placeholder="{{ __('Krótki opis tego, co zawiera ta playlista...') }}"
                    class="field @error('description') border-danger/40 @enderror"
                ></textarea>
                @error('description')
                    <p class="mt-1.5 text-caption text-danger">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="visibility" class="mb-2 block text-body-sm font-medium text-quartz">{{ __('Widoczność playlisty') }}</label>
                <select
                    id="visibility"
                    wire:model="visibility"
                    class="field bg-ink @error('visibility') border-danger/40 @enderror"
                >
                    <option value="public">{{ __('Publiczna (widoczna dla wszystkich w katalogu playlist)') }}</option>
                    <option value="unlisted">{{ __('Niepubliczna (dostępna tylko dla osób posiadających bezpośredni link)') }}</option>
                    <option value="private">{{ __('Prywatna (widoczna tylko dla Ciebie)') }}</option>
                </select>
                @error('visibility')
                    <p class="mt-1.5 text-caption text-danger">{{ $message }}</p>
                @enderror
            </div>

            @if ($availableVideos->isNotEmpty())
                <div class="border-t border-obsidian-edge pt-6">
                    <label class="mb-2 block text-body-sm font-medium text-quartz">{{ __('Wybierz początkowe filmy (opcjonalnie)') }}</label>
                    <p class="mb-4 text-caption text-ash">{{ __('Zaznacz filmy, które chcesz dodać od razu do playlisty. Kolejność i więcej filmów możesz dostosować później.') }}</p>

                    <div class="max-h-80 space-y-2 overflow-y-auto rounded-card border border-obsidian-edge bg-void/50 p-3">
                        @foreach ($availableVideos as $v)
                            <label class="flex items-center gap-3 rounded-pill p-2 transition hover:bg-cobalt/50 cursor-pointer">
                                <input
                                    type="checkbox"
                                    wire:model="selectedVideos"
                                    value="{{ $v->id }}"
                                    class="h-4 w-4 rounded border-obsidian-edge bg-ink text-frosted-lilac focus:ring-signal-blue"
                                >
                                <div class="h-9 w-16 shrink-0 overflow-hidden rounded-card bg-ink">
                                    @if ($v->thumbnail_path)
                                        <img src="{{ $v->thumbnailUrl() }}" alt="{{ $v->title }}" class="h-full w-full object-cover">
                                    @endif
                                </div>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-body-sm text-quartz">{{ $v->title }}</p>
                                    <p class="text-[11px] text-ash">{{ $v->user->name }} • {{ $v->durationForHumans() }}</p>
                                </div>
                            </label>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <div class="flex items-center justify-end gap-3">
            <a href="{{ route('playlists.user') }}" class="pill-quiet">{{ __('Anuluj') }}</a>
            <button type="submit" class="pill-solid !px-6">{{ __('Utwórz playlistę') }}</button>
        </div>
    </form>
</div>
