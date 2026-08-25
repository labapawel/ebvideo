{{-- Sidebar: nawigacja + kategorie. Na mobile chowany, sterowany przez x-data w layoucie. --}}
@php
    // Wysokość topbara (h-16 = 64px) – sidebar musi się z nią zgadzać, inaczej „ucieka" pod belkę.
    $navLink = 'flex items-center gap-3 rounded-nav px-3 py-1.5 text-body-sm transition';
    $navActive = 'bg-cobalt text-quartz';
    $navIdle = 'text-ash hover:bg-cobalt/50 hover:text-quartz';
@endphp

{{-- Na mobile: nakladka wysuwana z lewej. Na desktop: kolumna, ktora zwija sie do zera
     szerokosci (dlatego przejscie obejmuje tez width, nie tylko transform). --}}
<aside
    id="sidebar-nav"
    x-init="$el.dataset.ready = ''"
    class="fixed inset-y-0 left-0 z-40 w-64 shrink-0 -translate-x-full overflow-x-hidden border-r border-obsidian-edge bg-void [scrollbar-width:none] [-ms-overflow-style:none] [&::-webkit-scrollbar]:hidden
           transition-transform duration-200 lg:sticky lg:top-16 lg:z-0 lg:max-h-[calc(100vh-4rem-45px)]
           lg:translate-x-0 lg:border-transparent lg:bg-transparent lg:transition-[width,transform] lg:duration-200"
    :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
>
    <nav class="w-64 space-y-1 p-3 pb-4">
        {{-- Na mobile sidebar zaczyna się od góry ekranu, więc potrzebuje własnego nagłówka. --}}
        <div class="mb-3 flex items-center justify-between lg:hidden">
            <span class="font-display text-subheading font-medium">myTube</span>
            <button
                type="button"
                @click="sidebarOpen = false; sync()"
                class="rounded-pill p-2 text-mist transition hover:bg-cobalt hover:text-quartz"
                aria-label="{{ __('Zamknij menu') }}"
            >
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <a href="{{ route('home') }}"
           @click="closeOnMobile()"
           class="{{ $navLink }} {{ request()->routeIs('home') ? $navActive : $navIdle }}">
            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z" />
            </svg>
            {{ __('Główna') }}
        </a>

        <a href="{{ route('playlists.index') }}"
           @click="closeOnMobile()"
           class="{{ $navLink }} {{ request()->routeIs('playlists.index') ? $navActive : $navIdle }}">
            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z" />
            </svg>
            {{ __('Playlisty') }}
        </a>

        @auth
            <a href="{{ route('playlists.user') }}"
               @click="closeOnMobile()"
               class="{{ $navLink }} {{ request()->routeIs('playlists.user', 'playlists.create', 'playlists.edit') ? $navActive : $navIdle }}">
                <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 10h16M4 14h16M4 18h16" />
                </svg>
                {{ __('Moje playlisty') }}
            </a>
            <a href="{{ route('dashboard') }}"
               @click="closeOnMobile()"
               class="{{ $navLink }} {{ request()->routeIs('dashboard') ? $navActive : $navIdle }}">
                <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h10" />
                </svg>
                {{ __('Moje filmy') }}
            </a>
            <a href="{{ route('videos.upload') }}"
               @click="closeOnMobile()"
               class="{{ $navLink }} {{ request()->routeIs('videos.upload') ? $navActive : $navIdle }}">
                <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 16V4m0 0L8 8m4-4 4 4M4 16v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2" />
                </svg>
                {{ __('Wgraj film') }}
            </a>
        @endauth

        <div class="!my-3 border-t border-obsidian-edge"></div>

        <p class="eyebrow px-3 pb-1 text-xs">{{ __('Kategorie') }}</p>

        @forelse ($sidebarCategories as $category)
            <a href="{{ route('categories.show', $category) }}"
               @click="closeOnMobile()"
               class="{{ $navLink }} {{ request()->routeIs('categories.show') && request()->route('category')?->is($category) ? $navActive : $navIdle }}">
                <span class="grid h-5 w-5 shrink-0 place-items-center text-ash">#</span>
                <span class="truncate">{{ $category->name }}</span>
            </a>
        @empty
            <p class="px-3 py-1.5 text-caption text-ash">{{ __('Brak kategorii.') }}</p>
        @endforelse

        @auth
            <div class="!my-3 border-t border-obsidian-edge"></div>

            <a href="{{ route('categories.preferences') }}"
               @click="closeOnMobile()"
               class="{{ $navLink }} {{ request()->routeIs('categories.preferences') ? $navActive : $navIdle }}">
                <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.3 4.3a2 2 0 0 1 3.4 0l.6 1a2 2 0 0 0 2.2.9l1.1-.2a2 2 0 0 1 2.4 2.4l-.2 1.1a2 2 0 0 0 .9 2.2l1 .6a2 2 0 0 1 0 3.4l-1 .6a2 2 0 0 0-.9 2.2l.2 1.1a2 2 0 0 1-2.4 2.4l-1.1-.2a2 2 0 0 0-2.2.9l-.6 1a2 2 0 0 1-3.4 0" />
                    <circle cx="12" cy="12" r="3" />
                </svg>
                {{ __('Dostosuj kategorie') }}
            </a>

            @if (auth()->user()->is_admin)
                <div class="!my-3 border-t border-obsidian-edge"></div>

                <p class="eyebrow px-3 pb-1 text-xs text-frosted-lilac">{{ __('Administracja') }}</p>

                <a href="{{ route('admin.videos') }}"
                   @click="closeOnMobile()"
                   class="{{ $navLink }} {{ request()->routeIs('admin.videos') ? $navActive : $navIdle }}">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m15.75 10.5 4.72-4.72a.75.75 0 0 1 1.28.53v11.38a.75.75 0 0 1-1.28.53l-4.72-4.72M4.5 18.75h9a2.25 2.25 0 0 0 2.25-2.25v-9a2.25 2.25 0 0 0-2.25-2.25h-9A2.25 2.25 0 0 0 2.25 7.5v9a2.25 2.25 0 0 0 2.25 2.25Z" />
                    </svg>
                    {{ __('Zarządzaj filmami') }}
                </a>

                <a href="{{ route('admin.users') }}"
                   @click="closeOnMobile()"
                   class="{{ $navLink }} {{ request()->routeIs('admin.users') ? $navActive : $navIdle }}">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
                    </svg>
                    {{ __('Użytkownicy') }}
                </a>

                <a href="{{ route('admin.categories') }}"
                   @click="closeOnMobile()"
                   class="{{ $navLink }} {{ request()->routeIs('admin.categories') ? $navActive : $navIdle }}">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    {{ __('Zarządzaj kategoriami') }}
                </a>
            @endif
        @endauth
    </nav>
</aside>
