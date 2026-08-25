{{-- Komponent banera informującego o plikach cookies --}}
<div
    x-data="{
        showCookiesBanner: false,
        init() {
            try {
                if (!localStorage.getItem('mytube.cookies_accepted')) {
                    this.showCookiesBanner = true;
                }
            } catch (e) {
                this.showCookiesBanner = true;
            }
        },
        accept() {
            this.showCookiesBanner = false;
            try {
                localStorage.setItem('mytube.cookies_accepted', 'true');
            } catch (e) {}
        }
    }"
    x-show="showCookiesBanner"
    x-cloak
    x-transition:enter="ease-out duration-300"
    x-transition:enter-start="opacity-0 translate-y-4"
    x-transition:enter-end="opacity-100 translate-y-0"
    x-transition:leave="ease-in duration-200"
    x-transition:leave-start="opacity-100 translate-y-0"
    x-transition:leave-end="opacity-0 translate-y-4"
    class="fixed bottom-4 right-4 z-40 max-w-md p-4 surface-card shadow-float border border-sapphire sm:p-5 m-2"
    role="region"
    aria-label="{{ __('Informacja o plikach cookies') }}"
>
    <div class="flex items-start gap-3.5">
        <div class="grid h-9 w-9 shrink-0 place-items-center rounded-pill bg-cobalt text-frosted-lilac border border-sapphire">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9 9 0 1 0-9-9c0 1.488.36 2.891 1 4.127a9 9 0 0 0 8 4.873Zm0-14a1 1 0 1 0 0 2 1 1 0 0 0 0-2Zm-3 5a1 1 0 1 0 0 2 1 1 0 0 0 0-2Zm6 1a1 1 0 1 0 0 2 1 1 0 0 0 0-2Zm-2 4a1 1 0 1 0 0 2 1 1 0 0 0 0-2Z" />
            </svg>
        </div>

        <div class="flex-1 space-y-2">
            <h4 class="text-body-sm font-medium text-quartz">
                {{ __('Dbamy o Twoją prywatność') }}
            </h4>
            <p class="text-caption text-ash leading-relaxed">
                {{ __('Ta strona korzysta z plików cookies i lokalnej pamięci w celu zapewnienia prawidłowego działania serwisu, utrzymania sesji oraz streamingu HLS.') }}
            </p>
            <div class="flex flex-wrap items-center gap-3 pt-1">
                <button
                    type="button"
                    @click="accept()"
                    class="pill-solid !px-4 !py-1.5 !text-caption"
                >
                    {{ __('Rozumiem i akceptuję') }}
                </button>
                <button
                    type="button"
                    x-on:click.prevent="$dispatch('open-modal', 'cookies-policy')"
                    onclick="window.openModal ? window.openModal('cookies-policy') : window.dispatchEvent(new CustomEvent('open-modal', {detail: 'cookies-policy'}))"
                    class="text-caption text-frosted-lilac hover:underline focus:outline-none"
                >
                    {{ __('Szczegóły polityki cookies') }}
                </button>
            </div>
        </div>

        <button
            type="button"
            @click="accept()"
            class="rounded-pill p-1 text-ash hover:bg-cobalt hover:text-quartz transition"
            aria-label="{{ __('Zamknij informację o cookies') }}"
        >
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>
</div>
