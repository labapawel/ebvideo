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

        {{-- Prawa strona: Regulamin, Polityka cookies, ebTech.pl w jednej linii --}}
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
