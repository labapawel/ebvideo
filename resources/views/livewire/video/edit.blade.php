<div class="mx-auto max-w-4xl space-y-8">
    <div class="flex items-center justify-between border-b border-obsidian-edge pb-5">
        <div>
            <p class="eyebrow mb-1">{{ __('Edycja materiału') }}</p>
            <h1 class="text-heading font-medium text-quartz">{{ __('Edytuj film') }}</h1>
            <p class="mt-1 text-body-sm text-ash">{{ __('Zmień szczegóły, zaktualizuj miniaturę lub zarządzaj napisami.') }}</p>
        </div>
        <div class="flex shrink-0 items-center gap-2">
            <a
                href="{{ route('videos.notes', $video) }}"
                class="pill-quiet !border-signal-blue/50 !text-frosted-lilac hover:!bg-signal-blue/15"
            >
                {{ __('Opisy') }}
            </a>
            <a
                href="{{ route('videos.chapters', $video) }}"
                class="pill-quiet !border-signal-blue/50 !text-frosted-lilac hover:!bg-signal-blue/15"
            >
                {{ __('Rozdziały') }}
            </a>
            <button
                type="button"
                wire:confirm="{{ __('Czy na pewno chcesz bezpowrotnie usunąć ten film wraz ze wszystkimi plikami i komentarzami?') }}"
                wire:click="deleteVideo"
                class="pill-quiet !border-sapphire/50 !text-mist hover:!border-signal-blue hover:!text-quartz"
            >
                {{ __('Usuń film') }}
            </button>
        </div>
    </div>

    <form wire:submit="save" class="space-y-8">
        {{-- Szczegóły filmu --}}
        <div class="surface-card p-6 sm:p-8 space-y-6">
            <p class="eyebrow">{{ __('Informacje podstawowe') }}</p>

            <div>
                <label for="title" class="block text-caption font-medium uppercase text-ash">{{ __('Tytuł filmu') }} <span class="text-frosted-lilac">*</span></label>
                <input
                    type="text"
                    id="title"
                    wire:model="title"
                    class="field mt-2"
                >
                @error('title') <p class="text-caption text-frosted-lilac mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="description" class="block text-caption font-medium uppercase text-ash">{{ __('Opis') }}</label>
                <textarea
                    id="description"
                    wire:model="description"
                    rows="4"
                    class="field mt-2"
                ></textarea>
                @error('description') <p class="text-caption text-frosted-lilac mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                <div>
                    <label for="category_id" class="block text-caption font-medium uppercase text-ash">{{ __('Kategoria') }} <span class="text-frosted-lilac">*</span></label>
                    <select
                        id="category_id"
                        wire:model="category_id"
                        class="field mt-2"
                    >
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>
                    @error('category_id') <p class="text-caption text-frosted-lilac mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="visibility" class="block text-caption font-medium uppercase text-ash">{{ __('Widoczność') }} <span class="text-frosted-lilac">*</span></label>
                    <select
                        id="visibility"
                        wire:model="visibility"
                        class="field mt-2"
                    >
                        @foreach ($visibilities as $vis)
                            <option value="{{ $vis->value }}">{{ $vis->label() }}</option>
                        @endforeach
                    </select>
                    @error('visibility') <p class="text-caption text-frosted-lilac mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            {{-- Miniatura --}}
            <div class="border-t border-obsidian-edge pt-6">
                <label class="block text-caption font-medium uppercase text-ash">{{ __('Miniatura filmu') }}</label>
                <div class="mt-3 flex items-center gap-6">
                    @if ($video->thumbnail_path)
                        <img src="{{ $video->thumbnailUrl() }}" alt="{{ __('Aktualna miniatura') }}" class="h-24 w-40 rounded-card object-cover border border-sapphire/40">
                    @else
                        <div class="h-24 w-40 rounded-card bg-void border border-obsidian-edge flex items-center justify-center text-caption text-ash">
                            {{ __('Brak miniatury') }}
                        </div>
                    @endif
                    <div class="flex-1">
                        <label class="block text-caption text-ash mb-2">{{ __('Wgraj nową miniaturę, aby zastąpić obecną:') }}</label>
                        <input wire:model="thumbnailFile" type="file" accept="image/*" class="field file:mr-4 file:py-1.5 file:px-4 file:rounded-pill file:border-0 file:text-caption file:bg-cobalt file:text-quartz cursor-pointer">
                        @error('thumbnailFile') <p class="text-caption text-frosted-lilac mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>
        </div>

        {{-- Zarządzanie napisami --}}
        <div class="surface-card p-6 sm:p-8 space-y-6">
            <div>
                <p class="eyebrow mb-1">{{ __('Istniejące napisy') }}</p>
                @if ($existingSubtitles->isNotEmpty())
                    <div class="mt-3 divide-y divide-obsidian-edge rounded-card border border-obsidian-edge bg-void">
                        @foreach ($existingSubtitles as $sub)
                            <div class="flex items-center justify-between p-3.5">
                                <div class="flex items-center gap-3">
                                    <span class="rounded-pill bg-cobalt px-2.5 py-0.5 text-[11px] font-mono text-mist uppercase">{{ $sub->lang_code }}</span>
                                    <span class="text-body-sm font-medium text-quartz">{{ $sub->lang_name }}</span>
                                </div>
                                <button
                                    type="button"
                                    wire:confirm="{{ __('Czy na pewno chcesz usunąć te napisy?') }}"
                                    wire:click="deleteExistingSubtitle({{ $sub->id }})"
                                    class="text-caption text-ash hover:text-quartz font-medium"
                                >
                                    {{ __('Usuń') }}
                                </button>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="mt-2 text-caption text-ash">{{ __('Ten film nie ma jeszcze dodanych napisów.') }}</p>
                @endif
            </div>

            <div class="border-t border-obsidian-edge pt-5 space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-body-sm font-medium text-quartz">{{ __('Dodaj nowe napisy') }}</h3>
                        <p class="text-caption text-ash">{{ __('Obsługiwane formaty: VTT oraz SRT.') }}</p>
                    </div>
                    <button
                        type="button"
                        wire:click="addSubtitleRow"
                        class="pill-quiet !px-3 !py-1 !text-caption"
                    >
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        {{ __('Dodaj wiersz') }}
                    </button>
                </div>

                @if (count($newSubtitles) > 0)
                    <div class="space-y-3">
                        @foreach ($newSubtitles as $index => $sub)
                            <div class="flex flex-col sm:flex-row items-start sm:items-center gap-3 bg-void p-3 rounded-card border border-obsidian-edge" wire:key="new-sub-{{ $index }}">
                                <div class="w-full sm:w-28">
                                    <input
                                        type="text"
                                        wire:model="newSubtitles.{{ $index }}.lang_code"
                                        placeholder="{{ __('Kod (en)') }}"
                                        class="field !py-1.5 !text-caption"
                                    >
                                </div>
                                <div class="w-full sm:w-40">
                                    <input
                                        type="text"
                                        wire:model="newSubtitles.{{ $index }}.lang_name"
                                        placeholder="{{ __('Nazwa (English)') }}"
                                        class="field !py-1.5 !text-caption"
                                    >
                                </div>
                                <div class="flex-1 w-full">
                                    <input
                                        type="file"
                                        wire:model="newSubtitles.{{ $index }}.file"
                                        accept=".vtt,.srt"
                                        class="field !py-1.5 !text-caption file:mr-2 file:py-1 file:px-2.5 file:rounded-pill file:border-0 file:text-[11px] file:bg-cobalt file:text-quartz cursor-pointer"
                                    >
                                </div>
                                <button
                                    type="button"
                                    wire:click="removeSubtitleRow({{ $index }})"
                                    class="text-ash hover:text-quartz p-1 transition"
                                >
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        {{-- Przyciski akcji --}}
        <div class="flex items-center justify-end gap-3 pt-2">
            <a href="{{ route('dashboard') }}" class="pill-quiet">
                {{ __('Anuluj') }}
            </a>
            <button
                type="submit"
                class="pill-solid"
            >
                {{ __('Zapisz zmiany') }}
            </button>
        </div>
    </form>
</div>
