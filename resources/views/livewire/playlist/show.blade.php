<div class="space-y-8">
    {{-- Nagłówek playlisty --}}
    <div class="surface-card flex flex-col gap-6 p-6 sm:flex-row sm:items-start sm:p-8">
        {{-- Okładka playlisty --}}
        <div class="relative aspect-video w-full shrink-0 overflow-hidden rounded-card border border-obsidian-edge bg-ink sm:w-72">
            @if ($playlist->videos->isNotEmpty() && $playlist->videos->first()->thumbnail_path)
                <img src="{{ $playlist->videos->first()->thumbnailUrl() }}" alt="{{ $playlist->title }}" class="h-full w-full object-cover">
            @else
                <div class="flex h-full w-full items-center justify-center bg-abyss text-ash">
                    <svg class="h-12 w-12 opacity-40" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z" />
                    </svg>
                </div>
            @endif
        </div>

        {{-- Szczegóły playlisty --}}
        <div class="flex flex-1 flex-col justify-between">
            <div class="space-y-3">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="eyebrow">{{ __('Playlista') }}</span>
                    <span class="inline-flex items-center rounded-pill px-2.5 py-0.5 text-caption font-medium border border-obsidian-edge bg-void text-mist">
                        {{ $playlist->visibility->label() }}
                    </span>
                </div>

                <h1 class="text-display-sm font-normal text-quartz">{{ $playlist->title }}</h1>

                @if ($playlist->description)
                    <p class="text-body-sm text-mist whitespace-pre-line">{{ $playlist->description }}</p>
                @endif

                <div class="flex flex-wrap items-center gap-4 text-caption text-ash pt-2">
                    <span>{{ __('Autor:') }} <strong class="text-quartz font-medium">{{ $playlist->user->name }}</strong></span>
                    <span>•</span>
                    <span>{{ $videos->count() }} {{ trans_choice('{1} film|[2,4] filmy|filmów', $videos->count()) }}</span>
                    <span>•</span>
                    <span>{{ __('Łączny czas:') }} {{ $totalDuration }}</span>
                    <span>•</span>
                    <span>{{ __('Utworzono :date', ['date' => $playlist->created_at->format('d.m.Y')]) }}</span>
                </div>
            </div>

            <div class="mt-6 flex flex-wrap items-center gap-3 pt-4 border-t border-obsidian-edge/50">
                @if ($videos->isNotEmpty())
                    <a
                        href="{{ route('videos.show', ['video' => $videos->first(), 'list' => $playlist->uuid]) }}"
                        class="pill-solid !px-6"
                    >
                        <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                        {{ __('Odtwórz wszystkie') }}
                    </a>
                @endif

                @can('update', $playlist)
                    <a
                        href="{{ route('playlists.edit', $playlist) }}"
                        class="pill-quiet"
                    >
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125"/></svg>
                        {{ __('Zarządzaj / Edytuj') }}
                    </a>
                @endcan
            </div>
        </div>
    </div>

    @if (session('status'))
        <div class="rounded-card border border-sapphire/50 bg-cobalt p-4 text-body-sm font-medium text-quartz">
            {{ session('status') }}
        </div>
    @endif

    {{-- Lista filmów w playliście --}}
    <div class="space-y-4">
        <h2 class="text-heading font-medium text-quartz">{{ __('Filmy na liście (:count)', ['count' => $videos->count()]) }}</h2>

        @if ($videos->isNotEmpty())
            <div class="surface-card divide-y divide-obsidian-edge/50 overflow-hidden">
                @foreach ($videos as $index => $v)
                    <div class="flex items-center gap-4 p-4 transition hover:bg-cobalt/40 group">
                        <span class="w-6 text-center font-mono text-body-sm text-ash">{{ $index + 1 }}</span>

                        <a href="{{ route('videos.show', ['video' => $v, 'list' => $playlist->uuid]) }}" class="relative aspect-video w-32 shrink-0 overflow-hidden rounded-card bg-ink">
                            @if ($v->thumbnail_path)
                                <img src="{{ $v->thumbnailUrl() }}" alt="{{ $v->title }}" class="h-full w-full object-cover">
                            @endif
                            <div class="absolute bottom-1 right-1 rounded bg-ink/80 px-1 font-mono text-[10px] text-quartz">
                                {{ $v->durationForHumans() }}
                            </div>
                        </a>

                        <div class="min-w-0 flex-1">
                            <a href="{{ route('videos.show', ['video' => $v, 'list' => $playlist->uuid]) }}" class="line-clamp-1 text-body font-medium text-quartz transition hover:text-frosted-lilac">
                                {{ $v->title }}
                            </a>
                            <div class="mt-1 flex items-center gap-2 text-caption text-ash">
                                <span>{{ $v->user->name }}</span>
                                <span>•</span>
                                <span>{{ trans_choice('{1} :count wyświetlenie|[2,4] :count wyświetlenia|:count wyświetleń', $v->views_count, ['count' => number_format($v->views_count, 0, ',', ' ')]) }}</span>
                            </div>
                        </div>

                        <div class="flex items-center gap-2">
                            <a
                                href="{{ route('videos.show', ['video' => $v, 'list' => $playlist->uuid]) }}"
                                class="pill-quiet !p-2 opacity-0 group-hover:opacity-100 transition"
                                title="{{ __('Odtwórz od tego filmu') }}"
                            >
                                <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                            </a>

                            @can('update', $playlist)
                                <button
                                    type="button"
                                    wire:click="removeItem({{ $v->pivot->id }})"
                                    wire:confirm="{{ __('Czy na pewno chcesz usunąć ten film z playlisty?') }}"
                                    class="pill-quiet !p-2 text-ash transition hover:text-danger opacity-0 group-hover:opacity-100"
                                    title="{{ __('Usuń z playlisty') }}"
                                >
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                </button>
                            @endcan
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="surface-card p-12 text-center">
                <p class="text-body-sm text-ash">{{ __('Ta playlista nie zawiera jeszcze żadnych filmów.') }}</p>
                @can('update', $playlist)
                    <div class="mt-4">
                        <a href="{{ route('playlists.edit', $playlist) }}" class="pill-solid">{{ __('Dodaj filmy') }}</a>
                    </div>
                @endcan
            </div>
        @endif
    </div>
</div>
