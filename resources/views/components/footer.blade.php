@props(['class' => ''])

<footer {{ $attributes->merge(['class' => 'w-full shrink-0 border-t border-obsidian-edge bg-void/90 py-3 text-caption text-ash backdrop-blur ' . $class]) }}>
    <div class="flex w-full items-center justify-between gap-4 px-4 sm:px-6 lg:px-8 text-[13px] leading-tight">
        {{-- Lewa strona: Copyright i autor w jednej linii --}}
        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 overflow-hidden">
            <div class="flex items-center gap-1.5 whitespace-nowrap">
                <span class="text-mist">&copy; {{ date('Y') }} <span class="font-medium text-quartz">{{ config('app.name', 'myTube') }}</span>.</span>
                <span class="hidden sm:inline text-ash/80">{{ __('Wszelkie prawa zastrzeżone.') }} </span>
            </div>

            <span class="hidden md:inline text-slate/60 select-none">&bull;</span>

            <div class="flex items-center gap-1.5 whitespace-nowrap">
                <span class="text-ash/70"> {{ __('Projekt i realizacja:') }}</span>
                <a
                    href="https://ebTech.pl"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="group inline-flex items-center gap-1 font-medium text-frosted-lilac transition hover:text-quartz focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-frosted-lilac rounded px-0.5"
                >
                    <span class="group-hover:underline">ebTech Paweł Łaba</span>
                    <svg class="h-3 w-3 text-frosted-lilac/70 transition group-hover:text-quartz" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                    </svg>
                </a>
            </div>
        </div>

        {{-- Prawa strona: Regulamin, Polityka cookies, Licencja MIT, GitHub, ebTech.pl w jednej linii --}}
        <nav class="flex shrink-0 items-center gap-2.5 sm:gap-3 whitespace-nowrap" aria-label="{{ __('Nawigacja w stopce') }}">
            <button
                type="button"
                x-data=""
                x-on:click.prevent="$dispatch('open-modal', 'terms-of-service')"
                onclick="window.openModal ? window.openModal('terms-of-service') : window.dispatchEvent(new CustomEvent('open-modal', {detail: 'terms-of-service'}))"
                class="transition hover:text-quartz hover:underline focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-frosted-lilac rounded"
            >
                {{ __('Regulamin serwisu') }}
            </button>

            <span class="text-slate/60 select-none">&bull;</span>

            <button
                type="button"
                x-data=""
                x-on:click.prevent="$dispatch('open-modal', 'cookies-policy')"
                onclick="window.openModal ? window.openModal('cookies-policy') : window.dispatchEvent(new CustomEvent('open-modal', {detail: 'cookies-policy'}))"
                class="transition hover:text-quartz hover:underline focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-frosted-lilac rounded"
            >
                {{ __('Polityka cookies') }}
            </button>

            <span class="text-slate/60 select-none">&bull;</span>

            <button
                type="button"
                x-data=""
                x-on:click.prevent="$dispatch('open-modal', 'license-modal')"
                onclick="window.openModal ? window.openModal('license-modal') : window.dispatchEvent(new CustomEvent('open-modal', {detail: 'license-modal'}))"
                class="transition hover:text-quartz hover:underline focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-frosted-lilac rounded"
            >
                {{ __('Licencja MIT') }}
            </button>

            <span class="text-slate/60 select-none">&bull;</span>

            <a
                href="https://github.com/labapawel/ebvideo"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex items-center gap-1 font-medium text-ash transition hover:text-quartz hover:underline focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-frosted-lilac rounded"
                title="GitHub"
            >
                <svg class="h-3.5 w-3.5" fill="currentColor" viewBox="0 0 24 24">
                    <path fill-rule="evenodd" clip-rule="evenodd" d="M12 2C6.477 2 2 6.484 2 12.017c0 4.425 2.865 8.18 6.839 9.504.5.092.682-.217.682-.483 0-.237-.008-.868-.013-1.703-2.782.605-3.369-1.343-3.369-1.343-.454-1.158-1.11-1.466-1.11-1.466-.908-.62.069-.608.069-.608 1.003.07 1.53 1.032 1.53 1.032.892 1.53 2.341 1.088 2.91.832.092-.647.35-1.088.636-1.338-2.22-.253-4.555-1.113-4.555-4.951 0-1.093.39-1.988 1.029-2.688-.103-.253-.446-1.272.098-2.65 0 0 .84-.27 2.75 1.026A9.564 9.564 0 0112 6.844c.85.004 1.705.115 2.504.337 1.909-1.296 2.747-1.027 2.747-1.027.546 1.379.202 2.398.1 2.651.64.7 1.028 1.595 1.028 2.688 0 3.848-2.339 4.695-4.566 4.943.359.309.678.92.678 1.855 0 1.338-.012 2.419-.012 2.747 0 .268.18.58.688.482A10.019 10.019 0 0022 12.017C22 6.484 17.522 2 12 2z" />
                </svg>
                <span>GitHub</span>
            </a>

            <span class="hidden sm:inline text-slate/60 select-none">&bull;</span>

            <a
                href="https://ebTech.pl"
                target="_blank"
                rel="noopener noreferrer"
                class="hidden sm:inline-flex items-center gap-1 font-medium text-ash transition hover:text-quartz hover:underline focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-frosted-lilac rounded"
            >
                <span>ebTech.pl</span>
            </a>
        </nav>
    </div>
</footer>
