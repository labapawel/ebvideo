<div class="mx-auto max-w-6xl space-y-8" x-data="myTubeNoteEditor()">
    {{-- Nagłówek --}}
    <div class="flex flex-col gap-4 border-b border-obsidian-edge pb-5 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="eyebrow mb-1">{{ __('Opisy i notatki zsynchronizowane') }}</p>
            <h1 class="text-heading font-medium text-quartz">{{ $video->title }}</h1>
            <p class="mt-1 text-body-sm text-ash">
                {{ __('Dodaj sformatowane notatki (Markdown, kod z podświetlaniem składni), które pojawią się w panelu bocznym w wyznaczonym przedziale czasu.') }}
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

    @if (session('notes_status'))
        <div class="rounded-card border border-signal-blue/40 bg-signal-blue/10 px-4 py-3 text-body-sm text-quartz">
            {{ session('notes_status') }}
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
                            {{ __('+ Dodaj notatkę tutaj') }}
                        </button>
                    </div>
                    <p class="text-caption text-ash">
                        {{ __('Przewiń podgląd do właściwego momentu, a następnie użyj przycisków') }}
                        <span class="text-mist">„{{ __('Start') }}”</span> {{ __('lub') }} <span class="text-mist">„{{ __('Koniec') }}”</span> {{ __('przy konkretnym wierszu, aby pobrać czas.') }}
                    </p>
                </div>
            @else
                <div class="surface-card p-6 text-center">
                    <p class="text-body-sm text-quartz">{{ __('Podgląd będzie dostępny po zakończeniu przetwarzania filmu.') }}</p>
                    <p class="mt-1 text-caption text-ash">{{ __('Notatki możesz jednak zdefiniować już teraz.') }}</p>
                </div>
            @endif

            {{-- Języki notatek --}}
            <div class="surface-card p-4 space-y-3">
                <p class="eyebrow">{{ __('Wersje językowe') }}</p>

                @if ($tracks->isEmpty())
                    <p class="text-caption text-ash">{{ __('Brak zapisanych notatek. Wypełnij formularz obok i zapisz.') }}</p>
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
                                    wire:confirm="{{ __('Usunąć notatki w języku :lang?', ['lang' => $track->lang_name]) }}"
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

        {{-- Prawa kolumna: formularz notatek --}}
        <div class="xl:col-span-7 space-y-6">
            <form wire:submit="save" class="space-y-6">
                <div class="surface-card p-6 space-y-6">
                    <div class="flex flex-wrap items-end justify-between gap-4">
                        <p class="eyebrow">{{ __('Edytowana ścieżka') }}</p>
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

                    {{-- Wiersze notatek --}}
                    <div class="space-y-4 border-t border-obsidian-edge pt-6">
                        <div class="flex items-center justify-between">
                            <label class="block text-caption font-medium uppercase text-ash">{{ __('Notatki na osi czasu') }}</label>
                            <button type="button" wire:click="sortRows" class="text-caption text-ash hover:text-frosted-lilac">
                                {{ __('Uporządkuj po czasie') }}
                            </button>
                        </div>

                        @foreach ($rows as $index => $row)
                            <div class="rounded-card border border-sapphire/40 bg-void p-4 space-y-3" wire:key="note-row-{{ $index }}">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div class="flex flex-wrap items-center gap-2">
                                        {{-- Start --}}
                                        <div class="flex items-center gap-1">
                                            <span class="text-caption text-ash font-mono">{{ __('Od:') }}</span>
                                            <input wire:model="rows.{{ $index }}.start" type="text"
                                                class="field !py-1 w-20 text-center font-mono !text-caption" placeholder="0:00">
                                            @if ($video->isPlayable())
                                                <button type="button" @click="$wire.set('rows.{{ $index }}.start', currentLabel)"
                                                    class="pill-quiet !px-2 !py-0.5 !text-[11px]" title="{{ __('Wstaw bieżący czas podglądu jako początek') }}">
                                                    {{ __('Start') }}
                                                </button>
                                            @endif
                                        </div>

                                        {{-- End --}}
                                        <div class="flex items-center gap-1">
                                            <span class="text-caption text-ash font-mono">{{ __('Do:') }}</span>
                                            <input wire:model="rows.{{ $index }}.end" type="text"
                                                class="field !py-1 w-20 text-center font-mono !text-caption" placeholder="0:20">
                                            @if ($video->isPlayable())
                                                <button type="button" @click="$wire.set('rows.{{ $index }}.end', currentLabel)"
                                                    class="pill-quiet !px-2 !py-0.5 !text-[11px]" title="{{ __('Wstaw bieżący czas podglądu jako koniec') }}">
                                                    {{ __('Koniec') }}
                                                </button>
                                                <button type="button" @click="seekTo(@js($row['start']))"
                                                    class="pill-quiet !px-2 !py-0.5 !text-[11px]" title="{{ __('Przewiń podgląd do początku notatki') }}">
                                                    ▶
                                                </button>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="flex items-center gap-2">
                                        <button type="button" wire:click="togglePreview({{ $index }})"
                                            class="pill-quiet !px-2.5 !py-1 !text-caption {{ !empty($previewing[$index]) ? '!border-signal-blue !text-frosted-lilac bg-signal-blue/10' : '' }}">
                                            {{ !empty($previewing[$index]) ? __('Edytuj kod') : __('Podgląd') }}
                                        </button>
                                        <button type="button" wire:click="removeRow({{ $index }})"
                                            class="shrink-0 rounded-pill border border-sapphire/50 px-2.5 py-1 text-caption text-ash transition hover:border-danger/40 hover:text-danger"
                                            title="{{ __('Usuń notatkę') }}">&times;</button>
                                    </div>
                                </div>

                                @error("rows.{$index}.start") <p class="text-caption text-frosted-lilac">{{ $message }}</p> @enderror
                                @error("rows.{$index}.end") <p class="text-caption text-frosted-lilac">{{ $message }}</p> @enderror

                                {{-- Tytuł notatki --}}
                                <div>
                                    <input wire:model="rows.{{ $index }}.title" type="text"
                                        class="field !py-1.5 !text-body-sm font-medium" placeholder="{{ __('Tytuł notatki (opcjonalny)') }}">
                                    @error("rows.{$index}.title") <p class="mt-1 text-caption text-frosted-lilac">{{ $message }}</p> @enderror
                                </div>

                                {{-- Treść Markdown lub Podgląd HTML --}}
                                <div>
                                    @if (!empty($previewing[$index]))
                                        <div class="rounded border border-obsidian-edge bg-ink p-4 note-body min-h-[8rem]">
                                            @if (!empty($row['html_preview']))
                                                {!! $row['html_preview'] !!}
                                            @else
                                                <p class="text-caption text-ash italic">{{ __('Brak treści do podglądu.') }}</p>
                                            @endif
                                        </div>
                                    @else
                                        <textarea wire:model="rows.{{ $index }}.md" rows="6"
                                            class="field font-mono !text-caption"
                                            placeholder="{{ __('Treść notatki w formacie Markdown...') }}"></textarea>
                                        @error("rows.{$index}.md") <p class="mt-1 text-caption text-frosted-lilac">{{ $message }}</p> @enderror
                                    @endif
                                </div>
                            </div>
                        @endforeach

                        <button type="button" wire:click="addRow" class="pill-quiet w-full !py-2 !text-caption">
                            {{ __('+ Dodaj kolejną notatkę') }}
                        </button>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3">
                    <a href="{{ route('videos.show', $video) }}" class="pill-quiet !border-sapphire/50 !text-mist hover:!text-quartz">{{ __('Anuluj') }}</a>
                    <button type="submit" class="pill-solid" wire:loading.attr="disabled">
                        <span wire:loading.remove wire:target="save">{{ __('Zapisz notatki') }}</span>
                        <span wire:loading wire:target="save">{{ __('Zapisywanie…') }}</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    @if ($video->isPlayable())
        @push('scripts')
            <script>
                window.myTubeNoteEditor = window.myTubeNoteEditor || function () {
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
                window.myTubeNoteEditor = window.myTubeNoteEditor || function () {
                    return { currentLabel: '0:00', newLang: '', newLangName: '', seekTo() {} };
                };
            </script>
        @endpush
    @endif
</div>
