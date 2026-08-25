<x-modal name="cookies-policy" maxWidth="3xl" id="modal-cookies-policy">
    <div class="p-6 sm:p-8">
        {{-- Nagłówek okna --}}
        <div class="flex items-center justify-between border-b border-obsidian-edge pb-4 mb-6">
            <div class="flex items-center gap-3">
                <div class="grid h-10 w-10 shrink-0 place-items-center rounded-pill bg-cobalt text-frosted-lilac border border-sapphire">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9 9 0 1 0-9-9c0 1.488.36 2.891 1 4.127a9 9 0 0 0 8 4.873Zm0-14a1 1 0 1 0 0 2 1 1 0 0 0 0-2Zm-3 5a1 1 0 1 0 0 2 1 1 0 0 0 0-2Zm6 1a1 1 0 1 0 0 2 1 1 0 0 0 0-2Zm-2 4a1 1 0 1 0 0 2 1 1 0 0 0 0-2Z" />
                    </svg>
                </div>
                <div>
                    <h2 class="text-heading-sm font-medium text-quartz">
                        {{ __('Polityka Plików Cookies') }}
                    </h2>
                    <p class="text-caption text-ash">
                        {{ config('app.name', 'myTube') }} &bull; {{ __('Informacje o plikach cookies i technologiach śledzących') }}
                    </p>
                </div>
            </div>

            <button
                type="button"
                x-on:click="$dispatch('close')"
                onclick="window.closeModal ? window.closeModal('cookies-policy') : (document.getElementById('modal-cookies-policy').style.display='none')"
                class="rounded-pill p-2 text-ash hover:bg-cobalt hover:text-quartz transition"
                aria-label="{{ __('Zamknij') }}"
            >
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        {{-- Treść polityki cookies --}}
        <div class="max-h-[60vh] overflow-y-auto pr-3 space-y-6 text-body-sm text-mist leading-relaxed scrollbar-thin">
            {{-- Wprowadzenie --}}
            <div class="rounded-card border border-sapphire/40 bg-deep-sea/70 p-4 text-quartz">
                <p>
                    {{ __('Serwis :app wykorzystuje pliki cookies (tzw. ciasteczka) oraz pokrewne technologie (m.in. localStorage) w celu zapewnienia prawidłowego funkcjonowania platformy, zapamiętywania preferencji użytkownika, utrzymania sesji logowania oraz poprawnego działania odtwarzacza wideo HLS.', ['app' => config('app.name', 'myTube')]) }}
                </p>
            </div>

            {{-- 1. Czym są pliki cookies --}}
            <section class="space-y-2">
                <h3 class="text-subheading font-medium text-quartz flex items-center gap-2">
                    <span class="text-frosted-lilac font-mono text-caption">§ 1</span>
                    {{ __('Czym są pliki cookies?') }}
                </h3>
                <p class="text-ash text-caption">
                    {{ __('Pliki cookies to niewielkie pliki tekstowe zapisywane na urządzeniu końcowym Użytkownika (komputer, smartfon, tablet) podczas przeglądania stron internetowych. Umożliwiają one rozpoznanie urządzenia i odpowiednie wyświetlenie strony dopasowanej do indywidualnych preferencji.') }}
                </p>
            </section>

            {{-- 2. Do czego używamy cookies --}}
            <section class="space-y-3 rounded-card border border-frosted-lilac/30 bg-cobalt/30 p-4">
                <h3 class="text-subheading font-medium text-quartz flex items-center gap-2">
                    <span class="text-frosted-lilac font-mono text-caption">§ 2</span>
                    {{ __('Rodzaje i cele stosowania cookies w serwisie') }}
                </h3>
                <ul class="list-disc list-inside space-y-2 text-ash text-caption">
                    <li>
                        <strong class="text-quartz">{{ __('Niezbędne (techniczne):') }}</strong>
                        {{ __('Umożliwiają bezpieczne logowanie, autoryzację sesji (Laravel Session), ochronę przed atakami CSRF oraz zapamiętanie stanu interfejsu (np. zwinięcie bocznego paska nawigacji).') }}
                    </li>
                    <li>
                        <strong class="text-quartz">{{ __('Funkcjonalne i preferencje:') }}</strong>
                        {{ __('Służą do zapamiętywania wybranego języka interfejsu, preferencji kolejności kategorii oraz ustawień odtwarzacza wideo.') }}
                    </li>
                    <li>
                        <strong class="text-quartz">{{ __('Lokalna pamięć przeglądarki (localStorage):') }}</strong>
                        {{ __('Wykorzystywana do natychmiastowego renderowania układu strony bez efektu mrugania oraz do zapamiętania faktu zapoznania się z informacją o cookies.') }}
                    </li>
                </ul>
            </section>

            {{-- 3. Zarządzanie plikami cookies --}}
            <section class="space-y-2">
                <h3 class="text-subheading font-medium text-quartz flex items-center gap-2">
                    <span class="text-frosted-lilac font-mono text-caption">§ 3</span>
                    {{ __('Zarządzanie i blokowanie plików cookies') }}
                </h3>
                <p class="text-caption text-ash">
                    {{ __('Większość przeglądarek internetowych domyślnie zezwala na zapisywanie plików cookies. Użytkownik może w każdej chwili zmienić ustawienia dotyczące cookies w swojej przeglądarce, w tym całkowicie zablokować ich obsługę lub usunąć zapisane wcześniej pliki.') }}
                </p>
                <p class="text-caption text-ash">
                    {{ __('Należy pamiętać, że ograniczenie stosowania technicznych plików cookies może wpłynąć na niektóre funkcjonalności serwisu, takie jak logowanie czy odtwarzanie materiałów wideo.') }}
                </p>
            </section>
        </div>

        {{-- Stopka z przyciskiem zamknięcia --}}
        <div class="mt-6 pt-4 border-t border-obsidian-edge flex items-center justify-between">
            <p class="text-[11px] text-ash">
                {{ __('Ostatnia aktualizacja:') }} <span class="font-mono text-quartz">{{ date('Y-m-d') }}</span>
            </p>
            <x-secondary-button x-on:click="$dispatch('close')" onclick="window.closeModal ? window.closeModal('cookies-policy') : (document.getElementById('modal-cookies-policy').style.display='none')">
                {{ __('Rozumiem') }}
            </x-secondary-button>
        </div>
    </div>
</x-modal>
