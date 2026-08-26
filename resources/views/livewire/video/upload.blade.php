<div class="mx-auto max-w-4xl space-y-8">
    <div class="flex items-center justify-between border-b border-obsidian-edge pb-5">
        <div>
            <p class="eyebrow mb-1">{{ __('Publikacja') }}</p>
            <h1 class="text-heading font-medium text-quartz">{{ __('Wgraj nowy film') }}</h1>
            <p class="mt-1 text-body-sm text-ash">{{ __('Prześlij plik wideo, ustaw widoczność, opcjonalną miniaturę i napisy.') }}</p>
        </div>
    </div>

    <form
        wire:submit="save"
        class="space-y-8"
        x-data="{ isUploading: false, progress: 0, uploadError: null }"
        x-on:livewire-upload-start="isUploading = true; uploadError = null; progress = 0"
        x-on:livewire-upload-finish="isUploading = false; progress = 100"
        x-on:livewire-upload-cancel="isUploading = false"
        x-on:livewire-upload-error="isUploading = false; uploadError = '{{ __('Nie udało się przesłać pliku. Upewnij się, że plik nie przekracza limitu upload_max_filesize w PHP (domyślnie 40MB w XAMPP).') }}'"
        x-on:livewire-upload-progress="progress = $event.detail.progress"
    >
        {{-- Główny upload wideo --}}
        <div class="surface-card p-6 sm:p-8 space-y-4">
            <p class="eyebrow">{{ __('Plik źródłowy') }}</p>

            {{-- Stan 1: plik wgrany – potwierdzenie z możliwością podmiany --}}
            @if ($videoFile)
                <div class="rounded-card border border-success/40 bg-success/10 p-5">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex items-start gap-3">
                            <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-pill bg-success/20 text-success">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                            </span>
                            <div class="min-w-0">
                                <p class="text-body-sm font-semibold text-success">{{ __('Film został wgrany na serwer') }}</p>
                                <p class="mt-0.5 truncate text-body-sm text-quartz" title="{{ $videoFileName }}">{{ $videoFileName }}</p>
                                <p class="mt-0.5 text-caption text-ash">
                                    @if ($videoFileSize)
                                        {{ \Illuminate\Support\Number::fileSize($videoFileSize, precision: 1) }} &middot;
                                    @endif
                                    {{ __('Przetwarzanie ruszy dopiero po kliknięciu „Zapisz”.') }}
                                </p>
                            </div>
                        </div>

                        <div class="flex shrink-0 items-center gap-2">
                            <label for="video-replace" class="pill-quiet !px-4 !py-1.5 !text-caption cursor-pointer">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                {{ __('Podmień plik') }}
                                <input id="video-replace" wire:model="videoFile" type="file" class="sr-only" accept="video/*">
                            </label>
                            <button
                                type="button"
                                wire:click="removeVideoFile"
                                class="p-1.5 text-ash transition hover:text-danger"
                                title="{{ __('Usuń wgrany plik') }}"
                            >
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            </button>
                        </div>
                    </div>
                </div>
            @else
                {{-- Stan 2: brak pliku – strefa wyboru --}}
                <div
                    x-data="{ selectedName: '' }"
                    class="relative flex justify-center rounded-card border-2 border-dashed border-obsidian-edge bg-void/50 px-6 py-10 transition hover:border-sapphire"
                >
                    <div class="space-y-3 text-center">
                        <svg class="mx-auto h-12 w-12 text-ash" stroke="currentColor" fill="none" viewBox="0 0 48 48">
                            <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>

                        <div class="flex justify-center text-body-sm text-mist">
                            <label for="video-upload" class="pill-solid !py-2 !px-5 cursor-pointer">
                                <span>{{ __('Wybierz plik z dysku') }}</span>
                                <input
                                    id="video-upload"
                                    wire:model="videoFile"
                                    type="file"
                                    class="sr-only"
                                    accept="video/*"
                                    @change="selectedName = $event.target.files[0] ? $event.target.files[0].name : ''"
                                >
                            </label>
                        </div>
                        <p class="text-caption text-ash">{{ __('Obsługiwane formaty: MP4, MOV, MKV, WebM, AVI (do 5GB)') }}</p>

                        <div x-show="selectedName && isUploading" x-cloak class="pt-2 text-caption text-ash">
                            {{ __('Wysyłanie:') }} <span class="text-quartz" x-text="selectedName"></span>
                        </div>
                    </div>
                </div>
            @endif

            <div x-show="uploadError" x-cloak class="rounded-card border border-danger/40 bg-danger/15 p-3 text-caption text-danger">
                <span x-text="uploadError"></span>
            </div>

            {{-- Pasek postępu – widoczny niezależnie od stanu pliku --}}
            <div x-show="isUploading" x-cloak class="space-y-2 rounded-card border border-obsidian-edge bg-void/80 p-4">
                <div class="flex items-center justify-between text-body-sm">
                    <span class="font-medium text-quartz">{{ __('Wgrywanie pliku...') }}</span>
                    <span class="text-frosted-lilac" x-text="progress + '%'"></span>
                </div>
                <div class="h-2 w-full overflow-hidden rounded-pill bg-obsidian-edge">
                    <div class="h-2 rounded-pill bg-signal-blue transition-all duration-150" :style="'width: ' + progress + '%'"></div>
                </div>
                <p class="text-caption text-ash">{{ __('Nie zamykaj tej karty – pozostałe pola odblokują się po zakończeniu wysyłki.') }}</p>
            </div>

            @error('videoFile') <p class="text-caption text-danger">{{ $message }}</p> @enderror
        </div>

        {{-- Metadane blokujemy na czas wysylki: pisanie w trakcie uploadu
             gubilo tresc przy odswiezeniu komponentu po zakonczeniu transferu. --}}
        <fieldset
            :disabled="isUploading"
            :class="isUploading && 'pointer-events-none opacity-50'"
            class="space-y-8 transition-opacity"
        >
        {{-- Szczegóły filmu --}}
        <div class="surface-card p-6 sm:p-8 space-y-6">
            <p class="eyebrow">{{ __('Informacje podstawowe') }}</p>

            <div>
                <label for="title" class="block text-caption font-medium uppercase text-ash">{{ __('Tytuł filmu') }} <span class="text-frosted-lilac">*</span></label>
                <input
                    type="text"
                    id="title"
                    wire:model.blur="title"
                    placeholder="{{ __('Wpisz tytuł...') }}"
                    class="field mt-2"
                >
                @error('title') <p class="text-caption text-frosted-lilac mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="description" class="block text-caption font-medium uppercase text-ash">{{ __('Opis') }}</label>
                <textarea
                    id="description"
                    wire:model.blur="description"
                    rows="4"
                    placeholder="{{ __('Opisz swój film...') }}"
                    class="field mt-2"
                ></textarea>
                @error('description') <p class="text-caption text-frosted-lilac mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                <div>
                    <label for="category_id" class="block text-caption font-medium uppercase text-ash">{{ __('Kategoria') }} <span class="text-frosted-lilac">*</span></label>
                    <select
                        id="category_id"
                        wire:model.live="category_id"
                        class="field mt-2"
                    >
                        <option value="">{{ __('Wybierz kategorię...') }}</option>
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
                        wire:model.live="visibility"
                        class="field mt-2"
                    >
                        @foreach ($visibilities as $vis)
                            <option value="{{ $vis->value }}">{{ $vis->label() }}</option>
                        @endforeach
                    </select>
                    @error('visibility') <p class="text-caption text-frosted-lilac mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            {{-- Opcjonalna własna miniatura --}}
            <div class="border-t border-obsidian-edge pt-6">
                <label class="block text-caption font-medium uppercase text-ash">{{ __('Miniatura (opcjonalnie)') }}</label>
                <p class="text-caption text-ash mt-1">{{ __('Jeśli nie wgrasz miniatury, zostanie ona automatycznie wycięta z filmu.') }}</p>
                <input
                    wire:model="thumbnailFile"
                    type="file"
                    accept="image/*"
                    class="field mt-3 file:mr-4 file:py-1.5 file:px-4 file:rounded-pill file:border-0 file:text-caption file:font-medium file:bg-cobalt file:text-quartz hover:file:bg-sapphire/50 cursor-pointer"
                >
                @error('thumbnailFile') <p class="text-caption text-frosted-lilac mt-1">{{ $message }}</p> @enderror
            </div>
        </div>

        {{-- Napisy --}}
        <div class="surface-card p-6 sm:p-8 space-y-6">
            <div class="flex items-center justify-between border-b border-obsidian-edge pb-4">
                <div>
                    <p class="eyebrow mb-1">{{ __('Ścieżki tekstowe') }}</p>
                    <h2 class="text-subheading font-medium text-quartz">{{ __('Napisy (opcjonalnie)') }}</h2>
                    <p class="text-caption text-ash">{{ __('Obsługiwane formaty: .vtt oraz .srt (automatycznie konwertowane na VTT).') }}</p>
                </div>
                <button
                    type="button"
                    wire:click="addSubtitle"
                    class="pill-quiet !px-4 !py-1.5 !text-caption"
                >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    {{ __('Dodaj wiersz') }}
                </button>
            </div>

            @if (count($subtitles) > 0)
                <div class="space-y-3">
                    @foreach ($subtitles as $index => $sub)
                        <div class="flex flex-col sm:flex-row items-start sm:items-center gap-3 bg-void p-3 rounded-card border border-obsidian-edge" wire:key="sub-{{ $index }}">
                            <div class="w-full sm:w-28">
                                <input
                                    type="text"
                                    wire:model.blur="subtitles.{{ $index }}.lang_code"
                                    placeholder="{{ __('Kod (pl)') }}"
                                    class="field !py-1.5 !text-caption"
                                >
                            </div>
                            <div class="w-full sm:w-40">
                                <input
                                    type="text"
                                    wire:model.blur="subtitles.{{ $index }}.lang_name"
                                    placeholder="{{ __('Nazwa (Polski)') }}"
                                    class="field !py-1.5 !text-caption"
                                >
                            </div>
                            <div class="flex-1 w-full">
                                <input
                                    type="file"
                                    wire:model="subtitles.{{ $index }}.file"
                                    accept=".vtt,.srt"
                                    class="field !py-1.5 !text-caption file:mr-2 file:py-1 file:px-3 file:rounded-pill file:border-0 file:text-[11px] file:bg-cobalt file:text-quartz cursor-pointer"
                                >
                            </div>
                            <button
                                type="button"
                                wire:click="removeSubtitle({{ $index }})"
                                class="text-ash hover:text-quartz p-1 transition"
                            >
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            </button>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        </fieldset>

        {{-- Przyciski akcji --}}
        <div class="flex flex-col gap-3 pt-2 sm:flex-row sm:items-center sm:justify-end">
            <p x-show="isUploading" x-cloak class="text-caption text-ash sm:mr-auto">
                {{ __('Poczekaj na zakończenie wysyłki, zanim zapiszesz film.') }}
            </p>
            <a href="{{ route('dashboard') }}" class="pill-quiet">
                {{ __('Anuluj') }}
            </a>
            <button
                type="submit"
                class="pill-solid disabled:cursor-not-allowed disabled:opacity-50"
                :disabled="isUploading"
                wire:loading.attr="disabled"
                wire:target="save"
            >
                <span wire:loading.remove wire:target="save">{{ __('Zapisz i rozpocznij przetwarzanie') }}</span>
                <span wire:loading wire:target="save">{{ __('Zapisywanie...') }}</span>
            </button>
        </div>
    </form>
</div>
