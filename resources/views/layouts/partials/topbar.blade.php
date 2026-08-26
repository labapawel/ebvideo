{{-- Górna belka: logo, globalna wyszukiwarka, akcje użytkownika. Warstwa „Nav Veil". --}}
<header class="sticky top-0 z-40 border-b border-obsidian-edge bg-void/85 backdrop-blur">
    <div class="flex h-16 w-full items-center gap-3 px-5 sm:px-8 lg:px-10">
        <button
            type="button"
            @click="toggleSidebar()"
            class="rounded-nav p-2 text-ash transition hover:bg-cobalt hover:text-quartz"
            :aria-expanded="sidebarOpen.toString()"
            aria-controls="sidebar-nav"
            aria-label="Przełącz menu"
        >
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
        </button>

        <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-2.5">
            <svg class="h-6 w-6 text-frosted-lilac" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true">
                <rect x="2.75" y="4.75" width="18.5" height="14.5" rx="2.25" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M10 9.25 15 12l-5 2.75z" />
            </svg>
            <span class="font-display text-subheading font-medium">{{ config('app.name', 'myTube') }}</span>
        </a>

        {{-- Globalna wyszukiwarka – jedna instancja, na mobile zwęża się obok akcji. --}}
        <div class="mx-auto w-full max-w-md px-2">
            @if (\Livewire\Livewire::isDiscoverable('home.search'))
                <livewire:home.search />
            @endif
        </div>

        <div class="flex shrink-0 items-center gap-2">
            <x-theme-switcher />
            <x-language-switcher />

            @auth
                <a href="{{ route('videos.upload') }}" class="hidden pill-quiet !px-4 !py-2 sm:inline-flex">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                    </svg>
                    {{ __('Wgraj') }}
                </a>

                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button
                            class="grid h-9 w-9 place-items-center rounded-pill border border-sapphire bg-cobalt text-body-sm font-medium uppercase text-quartz transition hover:border-frosted-lilac"
                            aria-label="{{ __('Menu użytkownika') }}"
                        >
                            {{ mb_substr(auth()->user()->name, 0, 1) }}
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <x-dropdown-link :href="route('dashboard')">{{ __('Moje filmy') }}</x-dropdown-link>
                        <x-dropdown-link :href="route('categories.preferences')">{{ __('Moje kategorie') }}</x-dropdown-link>
                        <x-dropdown-link :href="route('profile.edit')">{{ __('Profil') }}</x-dropdown-link>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <x-dropdown-link :href="route('logout')"
                                onclick="event.preventDefault(); this.closest('form').submit();">
                                {{ __('Wyloguj') }}
                            </x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            @else
                <a href="{{ route('login') }}" class="px-3 py-2 text-body-sm text-quartz transition hover:underline">
                    {{ __('Zaloguj') }}
                </a>
                @if (config('features.registration', true))
                    <a href="{{ route('register') }}" class="pill-solid !px-5 !py-2.5">{{ __('Załóż konto') }}</a>
                @endif
            @endauth
        </div>
    </div>

</header>
