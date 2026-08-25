<div class="space-y-8">
    <div class="flex flex-col gap-4 border-b border-obsidian-edge pb-6 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="eyebrow mb-1">{{ __('Społeczność') }}</p>
            <h1 class="text-heading font-medium text-quartz">{{ __('Publiczne playlisty') }}</h1>
            <p class="mt-1 text-body-sm text-ash">{{ __('Odkrywaj kolekcje filmów przygotowane przez użytkowników myTube.') }}</p>
        </div>

        @auth
            <div class="flex items-center gap-3">
                <a
                    href="{{ route('playlists.user') }}"
                    class="pill-quiet"
                >
                    {{ __('Moje playlisty') }}
                </a>
                <a
                    href="{{ route('playlists.create') }}"
                    class="pill-solid"
                >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    {{ __('Nowa playlista') }}
                </a>
            </div>
        @endauth
    </div>

    {{-- Wyszukiwarka playlist --}}
    <div class="flex items-center justify-between gap-4">
        <div class="w-full max-w-sm">
            <input
                type="text"
                wire:model.live.debounce.300ms="search"
                placeholder="{{ __('Szukaj playlist...') }}"
                class="field !rounded-pill"
            >
        </div>
    </div>

    @if ($playlists->isNotEmpty())
        <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            @foreach ($playlists as $playlist)
                @php
                    $coverVideo = $playlist->videos->first();
                @endphp
                <div class="group relative flex flex-col overflow-hidden rounded-card border border-obsidian-edge bg-void/60 transition hover:border-sapphire">
                    <a href="{{ route('playlists.show', $playlist) }}" class="relative aspect-video w-full overflow-hidden bg-ink">
                        @if ($coverVideo && $coverVideo->thumbnail_path)
                            <img src="{{ $coverVideo->thumbnailUrl() }}" alt="{{ $playlist->title }}" class="h-full w-full object-cover transition duration-300 group-hover:scale-105">
                        @else
                            <div class="flex h-full w-full items-center justify-center bg-abyss text-ash">
                                <svg class="h-10 w-10 opacity-40" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z" />
                                </svg>
                            </div>
                        @endif

                        {{-- Licznik filmów w prawym dolnym rogu miniaturki --}}
                        <div class="absolute bottom-2 right-2 flex items-center gap-1.5 rounded-card bg-ink/80 px-2 py-1 text-caption font-medium text-quartz backdrop-blur-sm">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16" />
                            </svg>
                            <span>{{ $playlist->videos_count }} {{ trans_choice('{1} film|[2,4] filmy|filmów', $playlist->videos_count) }}</span>
                        </div>
                    </a>

                    <div class="flex flex-1 flex-col p-4">
                        <a href="{{ route('playlists.show', $playlist) }}" class="line-clamp-2 text-body font-medium text-quartz transition hover:text-frosted-lilac">
                            {{ $playlist->title }}
                        </a>

                        @if ($playlist->description)
                            <p class="mt-1 line-clamp-2 text-caption text-ash">{{ $playlist->description }}</p>
                        @endif

                        <div class="mt-auto pt-3 flex items-center justify-between text-caption text-ash border-t border-obsidian-edge/40">
                            <span>{{ $playlist->user->name }}</span>
                            <span>{{ $playlist->created_at->diffForHumans() }}</span>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="pt-4">
            {{ $playlists->links() }}
        </div>
    @else
        <div class="surface-card p-12 text-center">
            <svg class="mx-auto h-10 w-10 text-ash" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z" />
            </svg>
            <h3 class="mt-3 text-body font-medium text-quartz">{{ __('Brak publicznych playlist') }}</h3>
            <p class="mt-1 text-body-sm text-ash">{{ __('Nie znaleziono playlist pasujących do kryteriów.') }}</p>
        </div>
    @endif
</div>
