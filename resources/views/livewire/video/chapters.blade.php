<div class="mx-auto max-w-6xl space-y-8" x-data="myTubeChapterEditor()">
    {{-- Nagłówek --}}
    <div class="flex flex-col gap-4 border-b border-obsidian-edge pb-5 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="eyebrow mb-1">{{ __('Rozdziały materiału') }}</p>
            <h1 class="text-heading font-medium text-quartz">{{ $video->title }}</h1>
            <p class="mt-1 text-body-sm text-ash">
                {{ __('Oznacz miejsca na pasku postępu i dodaj opisy, które pojawią się nad playlistą podczas odtwarzania.') }}
            </p>
        </div>
        <div class="flex shrink-0 gap-2">
            <a href="{{ route('videos.edit', $video) }}" class="pill-quiet !border-sapphire/50 !text-mist hover:!border-signal-blue hover:!text-quartz">
                {{ __('Edycja filmu') }}
            </a>
            <a href="{{ route('videos.show', $video) }}" class="pill-quiet !border-sapphire/50 !text-mist hover:!border-signal-blue hover:!text-quartz">
                {{ __('Podgląd') }}
            </a>
        </div>
    </div>

    @if (session('chapters_status'))
        <div class="rounded-card border border-signal-blue/40 bg-signal-blue/10 px-4 py-3 text-body-sm text-quartz">
            {{ session('chapters_status') }}
        </div>
    @endif

    <div class="grid grid-cols-1 gap-8 xl:grid-cols-12 items-start">
        {{-- Lewa kolumna: podgląd odtwarzacza --}}
        <div class="xl:col-span-5 space-y-4 xl:sticky xl:top-6">
            @if ($video->isPlayable())
                <div wire:ignore class="overflow-hidden rounded-card border border-sapphire bg-ink shadow-[0_16px_32px_rgba(0,0,0,0.45)]">
                    <video x-ref="preview" class="w-full" playsinline controls
                        @if ($video->thumbnailUrl()) poster="{{ $video->thumbnailUrl() }}" @endif></video>
                </div>

                <div class="surface-card p-4 space-y-3">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <p class="text-caption uppercase text-ash">{{ __('Bieżąca pozycja') }}</p>
                            <p class="font-mono text-heading-sm text-frosted-lilac" x-text="currentLabel">0:00</p>
                        </div>
                        <button type="button"
                            @click="$wire.addRow(currentLabel)"
                            class="pill-quiet !border-signal-blue/50 !text-frosted-lilac hover:!bg-signal-blue/15">
                            {{ __('+ Dodaj rozdział tutaj') }}
                        </button>
                    </div>
                    <p class="text-caption text-ash">
                        {{ __('Przewiń podgląd do właściwego momentu, a następnie dodaj rozdział lub użyj przycisku') }}
                        <span class="text-mist">„{{ __('Ustaw') }}”</span> {{ __('przy konkretnym wierszu, aby przepisać czas.') }}
                    </p>
                </div>
            @else
                <div class="surface-card p-6 text-center">
                    <p class="text-body-sm text-quartz">{{ __('Podgląd będzie dostępny po zakończeniu przetwarzania filmu.') }}</p>
                    <p class="mt-1 text-caption text-ash">{{ __('Rozdziały możesz jednak zdefiniować już teraz.') }}</p>
                </div>
            @endif

            {{-- Języki rozdziałów --}}
            <div class="surface-card p-4 space-y-3">
                <p class="eyebrow">{{ __('Wersje językowe') }}</p>

                @if ($tracks->isEmpty())
                    <p class="text-caption text-ash">{{ __('Brak zapisanych rozdziałów. Wypełnij formularz obok i zapisz.') }}</p>
                @else
                    <div class="flex flex-wrap gap-2">
                        @foreach ($tracks as $track)
                            <div class="flex items-center gap-1 rounded-pill border {{ $track->lang_code === $langCode ? 'border-signal-blue bg-signal-blue/15 text-quartz' : 'border-sapphire/50 text-mist' }} px-3 py-1">
                                <button type="button" wire:click="loadTrack('{{ $track->lang_code }}')" class="text-caption">
                                    {{ $track->lang_name }}
                                    @if ($track->is_default)
                                        <span class="ml-1 text-frosted-lilac" title="{{ __('Ścieżka domyślna') }}">★</span>
                                    @endif
                                </button>
                                <button type="button"
                                    wire:click="deleteTrack('{{ $track->lang_code }}')"
                                    wire:confirm="{{ __('Usunąć rozdziały w języku :lang?', ['lang' => $track->lang_name]) }}"
                                    class="ml-1 text-caption text-ash hover:text-danger"
                                    title="{{ __('Usuń tę wersję językową') }}">&times;</button>
                            </div>
                        @endforeach
                    </div>
                @endif

                <div class="flex gap-2 border-t border-obsidian-edge pt-3">
                    <input type="text" x-model="newLang" placeholder="{{ __('kod, np. en') }}" class="field !py-1.5 !text-caption w-24">
                    <input type="text" x-model="newLangName" placeholder="{{ __('nazwa, np. English') }}" class="field !py-1.5 !text-caption flex-1">
                    <button type="button"
                        @click="if (newLang.trim()) { $wire.startNewLanguage(newLang, newLangName); newLang = ''; newLangName = ''; }"
                        class="pill-quiet !px-3 !text-caption shrink-0">
                        {{ __('Dodaj język') }}
                    </button>
                </div>
            </div>
        </div>

        {{-- Prawa kolumna: formularz rozdziałów --}}
        <div class="xl:col-span-7 space-y-6">
            <form wire:submit="save" class="space-y-6">
                <div class="surface-card p-6 space-y-6">
                    <div class="flex flex-wrap items-end justify-between gap-4">
                        <p class="eyebrow">{{ __('Edytowana ścieżka') }}</p>
                        <button type="button" wire:click="toggleImport" class="pill-quiet !px-3 !py-1 !text-caption">
                            {{ $showImport ? __('Ukryj import') : __('Importuj spis') }}
                        </button>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div>
                            <label for="langCode" class="block text-caption font-medium uppercase text-ash">{{ __('Kod języka') }} <span class="text-frosted-lilac">*</span></label>
                            <input id="langCode" wire:model="langCode" type="text" class="field mt-2" placeholder="pl">
                            @error('langCode') <p class="mt-1 text-caption text-frosted-lilac">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="langName" class="block text-caption font-medium uppercase text-ash">{{ __('Nazwa języka') }} <span class="text-frosted-lilac">*</span></label>
                            <input id="langName" wire:model="langName" type="text" class="field mt-2" placeholder="Polski">
                            @error('langName') <p class="mt-1 text-caption text-frosted-lilac">{{ $message }}</p> @enderror
                        </div>
                        <div class="flex items-end pb-2">
                            <label class="flex cursor-pointer items-center gap-2 text-body-sm text-mist">
                                <input type="checkbox" wire:model="isDefault" class="rounded border-sapphire bg-void text-frosted-lilac focus:ring-signal-blue">
                                {{ __('Ścieżka domyślna') }}
                            </label>
                        </div>
                    </div>

                    @if ($showImport)
                        <div class="rounded-card border border-sapphire/50 bg-void p-4 space-y-3">
                            <label for="importText" class="block text-caption font-medium uppercase text-ash">{{ __('Wklej spis rozdziałów') }}</label>
                            <p class="text-caption text-ash">
                                {{ __('Jedna linia na rozdział, np.') }} <span class="font-mono text-mist">4:31 Instalacja — konfiguracja środowiska</span>.
                                {{ __('Obsługiwany jest też plik WebVTT z rozdziałami.') }}
                            </p>
                            <textarea id="importText" wire:model="importText" rows="6" class="field font-mono !text-caption"
                                placeholder="0:00 Wstęp&#10;4:31 Instalacja — konfiguracja środowiska&#10;12:05 Podsumowanie"></textarea>
                            @error('importText') <p class="text-caption text-frosted-lilac">{{ $message }}</p> @enderror
                            <button type="button" wire:click="importChapters" class="pill-quiet !border-signal-blue/50 !text-frosted-lilac hover:!bg-signal-blue/15 !text-caption">
                                {{ __('Wczytaj do formularza') }}
                            </button>
                        </div>
                    @endif

                    {{-- Wiersze rozdziałów --}}
                    <div class="space-y-3 border-t border-obsidian-edge pt-6">
                        <div class="flex items-center justify-between">
                            <label class="block text-caption font-medium uppercase text-ash">{{ __('Rozdziały') }}</label>
                            <button type="button" wire:click="sortRows" class="text-caption text-ash hover:text-frosted-lilac">
                                {{ __('Uporządkuj po czasie') }}
                            </button>
                        </div>

                        @foreach ($rows as $index => $row)
                            <div class="rounded-card border border-sapphire/40 bg-void p-4 space-y-3" wire:key="chapter-row-{{ $index }}">
                                <div class="flex flex-wrap items-start gap-3">
                                    <div class="w-28 shrink-0">
                                        <input wire:model="rows.{{ $index }}.start" type="text"
                                            class="field !py-1.5 text-center font-mono !text-caption" placeholder="0:00"
                                            x-ref="start{{ $index }}">
                                        @error("rows.{$index}.start") <p class="mt-1 text-caption text-frosted-lilac">{{ $message }}</p> @enderror
                                    </div>

                                    @if ($video->isPlayable())
                                        <div class="flex shrink-0 gap-1 pt-0.5">
                                            <button type="button" @click="$wire.set('rows.{{ $index }}.start', currentLabel)"
                                                class="pill-quiet !px-2 !py-1 !text-caption" title="{{ __('Wstaw bieżący czas z podglądu') }}">
                                                {{ __('Ustaw') }}
                                            </button>
                                            <button type="button" @click="seekTo(@js($row['start']))"
                                                class="pill-quiet !px-2 !py-1 !text-caption" title="{{ __('Przewiń podgląd do tego momentu') }}">
                                                ▶
                                            </button>
                                        </div>
                                    @endif

                                    <div class="min-w-[12rem] flex-1">
                                        <input wire:model="rows.{{ $index }}.title" type="text"
                                            class="field !py-1.5 !text-body-sm" placeholder="{{ __('Tytuł rozdziału') }}">
                                        @error("rows.{$index}.title") <p class="mt-1 text-caption text-frosted-lilac">{{ $message }}</p> @enderror
                                    </div>

                                    <button type="button" wire:click="removeRow({{ $index }})"
                                        class="shrink-0 rounded-pill border border-sapphire/50 px-2.5 py-1 text-caption text-ash transition hover:border-danger/40 hover:text-danger"
                                        title="{{ __('Usuń rozdział') }}">&times;</button>
                                </div>

                                <div>
                                    <textarea wire:model="rows.{{ $index }}.description" rows="2"
                                        class="field !text-caption" placeholder="{{ __('Opis widoczny nad playlistą w trakcie tego rozdziału (opcjonalny)') }}"></textarea>
                                    @error("rows.{$index}.description") <p class="mt-1 text-caption text-frosted-lilac">{{ $message }}</p> @enderror
                                </div>
                            </div>
                        @endforeach

                        <button type="button" wire:click="addRow" class="pill-quiet w-full !py-2 !text-caption">
                            {{ __('+ Dodaj kolejny rozdział') }}
                        </button>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3">
                    <a href="{{ route('videos.show', $video) }}" class="pill-quiet !border-sapphire/50 !text-mist hover:!text-quartz">{{ __('Anuluj') }}</a>
                    <button type="submit" class="pill-solid" wire:loading.attr="disabled">
                        <span wire:loading.remove wire:target="save">{{ __('Zapisz rozdziały') }}</span>
                        <span wire:loading wire:target="save">{{ __('Zapisywanie…') }}</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    @if ($video->isPlayable())
        @push('scripts')
            <script>
                window.myTubeChapterEditor = window.myTubeChapterEditor || function () {
                    return {
                        hls: null,
                        player: null,
                        currentSeconds: 0,
                        currentLabel: '0:00',
                        newLang: '',
                        newLangName: '',

                        init() {
                            const video = this.$refs.preview;
                            if (! video) return;

                            const src = @js($video->streamUrl());

                            if (window.Hls && window.Hls.isSupported()) {
                                this.hls = new window.Hls();
                                this.hls.loadSource(src);
                                this.hls.attachMedia(video);
                            } else if (video.canPlayType('application/vnd.apple.mpegurl')) {
                                video.src = src;
                            }

                            this.player = new window.Plyr(video, { captions: { active: false } });

                            video.addEventListener('timeupdate', () => {
                                this.currentSeconds = Math.floor(video.currentTime || 0);
                                this.currentLabel = this.format(this.currentSeconds);
                            });
                        },

                        seekTo(time) {
                            const video = this.$refs.preview;
                            if (! video) return;

                            video.currentTime = this.parse(time);
                        },

                        parse(time) {
                            const parts = String(time).trim().split(':').map(Number);
                            if (parts.some(isNaN)) return 0;
                            if (parts.length === 3) return parts[0] * 3600 + parts[1] * 60 + parts[2];
                            if (parts.length === 2) return parts[0] * 60 + parts[1];
                            return parts[0] || 0;
                        },

                        format(seconds) {
                            seconds = Math.max(0, Math.floor(seconds));
                            const h = Math.floor(seconds / 3600);
                            const m = Math.floor((seconds % 3600) / 60);
                            const s = seconds % 60;
                            const pad = (n) => String(n).padStart(2, '0');

                            return h > 0 ? `${h}:${pad(m)}:${pad(s)}` : `${m}:${pad(s)}`;
                        },

                        destroy() {
                            if (this.player) this.player.destroy();
                            if (this.hls) this.hls.destroy();
                        },
                    };
                };
            </script>
        @endpush
    @else
        @push('scripts')
            <script>
                window.myTubeChapterEditor = window.myTubeChapterEditor || function () {
                    return { currentLabel: '0:00', newLang: '', newLangName: '', seekTo() {} };
                };
            </script>
        @endpush
    @endif
</div>
