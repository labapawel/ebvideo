<x-modal name="terms-of-service" maxWidth="3xl" id="modal-terms-of-service">
    <div class="p-6 sm:p-8">
        {{-- Nagłówek okna --}}
        <div class="flex items-center justify-between border-b border-obsidian-edge pb-4 mb-6">
            <div class="flex items-center gap-3">
                <div class="grid h-10 w-10 shrink-0 place-items-center rounded-pill bg-cobalt text-frosted-lilac border border-sapphire">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25" />
                    </svg>
                </div>
                <div>
                    <h2 class="text-heading-sm font-medium text-quartz">
                        {{ __('Regulamin Serwisu i Polityka Antypiracka') }}
                    </h2>
                    <p class="text-caption text-ash">
                        {{ config('app.name', 'myTube') }} &bull; {{ __('Ochrona własności intelektualnej i zasady korzystania') }}
                    </p>
                </div>
            </div>

            <button
                type="button"
                x-on:click="$dispatch('close')"
                onclick="window.closeModal ? window.closeModal('terms-of-service') : (document.getElementById('modal-terms-of-service').style.display='none')"
                class="rounded-pill p-2 text-ash hover:bg-cobalt hover:text-quartz transition"
                aria-label="{{ __('Zamknij') }}"
            >
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        {{-- Treść regulaminu --}}
        <div class="max-h-[60vh] overflow-y-auto pr-3 space-y-6 text-body-sm text-mist leading-relaxed scrollbar-thin">
            {{-- Wprowadzenie --}}
            <div class="rounded-card border border-sapphire/40 bg-deep-sea/70 p-4 text-quartz">
                <p>
                    {{ __('Niniejszy Regulamin określa zasady korzystania z serwisu :app, ze szczególnym uwzględnieniem ochrony praw autorskich, zakazu dystrybucji treści pirackich oraz procedur zgłaszania naruszeń (Notice & Takedown).', ['app' => config('app.name', 'myTube')]) }}
                </p>
            </div>

            {{-- 1. Postanowienia ogólne --}}
            <section class="space-y-2">
                <h3 class="text-subheading font-medium text-quartz flex items-center gap-2">
                    <span class="text-frosted-lilac font-mono text-caption">§ 1</span>
                    {{ __('Postanowienia ogólne i rejestracja konta') }}
                </h3>
                <ul class="list-disc list-inside space-y-1 text-ash text-caption">
                    <li>{{ __('Rejestracja i korzystanie z serwisu oznacza pełną akceptację niniejszego regulaminu.') }}</li>
                    <li>{{ __('Użytkownik zobowiązany jest do podawania prawdziwych danych oraz zabezpieczenia danych dostępowych do swojego konta.') }}</li>
                    <li>{{ __('Zabronione jest współdzielenie kont z osobami trzecimi w celu omijania zabezpieczeń platformy.') }}</li>
                </ul>
            </section>

            {{-- 2. Klauzula Antypiracka i Prawa Autorskie --}}
            <section class="space-y-3 rounded-card border border-frosted-lilac/30 bg-cobalt/30 p-4">
                <h3 class="text-subheading font-medium text-quartz flex items-center gap-2">
                    <span class="text-frosted-lilac font-mono text-caption">§ 2</span>
                    {{ __('Polityka Antypiracka i Prawa Własności Intelektualnej') }}
                </h3>
                <p class="text-quartz text-body-sm font-medium">
                    {{ __('Serwis :app stosuje politykę zerowej tolerancji dla piractwa internetowego i nielegalnego rozpowszechniania utworów audiowizualnych.', ['app' => config('app.name', 'myTube')]) }}
                </p>
                <ul class="list-disc list-inside space-y-1.5 text-ash text-caption">
                    <li>
                        <strong class="text-quartz">{{ __('Prawo do dysponowania treściami:') }}</strong>
                        {{ __('Użytkownik wgrywający materiał wideo oświadcza, że jest jego wyłącznym autorem lub posiada wszelkie niezbędne prawa autorskie, licencje oraz zgody na jego publikację i streaming.') }}
                    </li>
                    <li>
                        <strong class="text-quartz">{{ __('Bezwzględny zakaz publikacji piractwa:') }}</strong>
                        {{ __('Zabrania się wgrywania filmów kinowych, seriali telewizyjnych, transmisji sportowych, nagrań koncertów lub jakichkolwiek innych materiałów objętych prawami osób trzecich bez ich wyraźnej pisemnej zgody.') }}
                    </li>
                    <li>
                        <strong class="text-quartz">{{ __('Zakaz łamania zabezpieczeń DRM / HLS:') }}</strong>
                        {{ __('Zabrania się podejmowania prób nieautoryzowanego pobierania, deszyfrowania lub ripowania fragmentów wideo (.m3u8, .ts) udostępnianych w ramach platformy.') }}
                    </li>
                </ul>
            </section>

            {{-- 3. Procedura zgłaszania naruszeń i blokowania treści (DMCA / Notice and Takedown) --}}
            <section class="space-y-2">
                <h3 class="text-subheading font-medium text-quartz flex items-center gap-2">
                    <span class="text-frosted-lilac font-mono text-caption">§ 3</span>
                    {{ __('Procedura zgłaszania naruszeń praw (Notice & Takedown)') }}
                </h3>
                <p class="text-caption text-ash">
                    {{ __('W przypadku powzięcia wiarygodnej wiadomości o bezprawnym charakterze zamieszczonych materiałów wideo, Administrator serwisu podejmuje natychmiastowe kroki w celu uniemożliwienia dostępu do tych materiałów.') }}
                </p>
                <ul class="list-disc list-inside space-y-1 text-ash text-caption">
                    <li>{{ __('Właściciele praw autorskich mogą zgłaszać naruszenia bezpośrednio do administratorów serwisu.') }}</li>
                    <li>{{ __('Zgłoszenie powinno zawierać dokładny identyfikator filmu (UUID lub link), dowód posiadania praw autorskich oraz dane kontaktowe zgłaszającego.') }}</li>
                    <li>{{ __('Materiały będące przedmiotem sporu zostaną natychmiast zablokowane do czasu wyjaśnienia sprawy.') }}</li>
                </ul>
            </section>

            {{-- 4. Odpowiedzialność użytkownika i sankcje --}}
            <section class="space-y-2">
                <h3 class="text-subheading font-medium text-quartz flex items-center gap-2">
                    <span class="text-frosted-lilac font-mono text-caption">§ 4</span>
                    {{ __('Odpowiedzialność i sankcje za naruszenia') }}
                </h3>
                <ul class="list-disc list-inside space-y-1 text-ash text-caption">
                    <li>{{ __('Pełną odpowiedzialność prawną i cywilną za wgrane treści ponosi wyłącznie użytkownik zamieszczający dany materiał.') }}</li>
                    <li>{{ __('W przypadku stwierdzenia naruszenia prawa autorskiego Administrator zastrzega sobie prawo do natychmiastowego usunięcia wideo, zablokowania lub bezpowrotnego skasowania konta użytkownika.') }}</li>
                    <li>{{ __('W rażących przypadkach dane sprawcy naruszenia mogą zostać przekazane uprawnionym organom ścigania zgodnie z obowiązującymi przepisami prawa.') }}</li>
                </ul>
            </section>

            {{-- 5. Poziomy widoczności --}}
            <section class="space-y-2">
                <h3 class="text-subheading font-medium text-quartz flex items-center gap-2">
                    <span class="text-frosted-lilac font-mono text-caption">§ 5</span>
                    {{ __('Zasady widoczności i streamingu') }}
                </h3>
                <p class="text-caption text-ash">
                    {{ __('Użytkownik publikujący materiał decyduje o jego statusie widoczności (Publiczny, Wewnętrzny, Prywatny). Ustawienie statusu prywatnego lub wewnętrznego nie zwalnia z obowiązku przestrzegania praw autorskich.') }}
                </p>
            </section>
        </div>

        {{-- Stopka z przyciskiem zamknięcia --}}
        <div class="mt-6 pt-4 border-t border-obsidian-edge flex items-center justify-between">
            <p class="text-[11px] text-ash">
                {{ __('Ostatnia aktualizacja:') }} <span class="font-mono text-quartz">{{ date('Y-m-d') }}</span>
            </p>
            <x-secondary-button x-on:click="$dispatch('close')" onclick="window.closeModal ? window.closeModal('terms-of-service') : (document.getElementById('modal-terms-of-service').style.display='none')">
                {{ __('Rozumiem i akceptuję') }}
            </x-secondary-button>
        </div>
    </div>
</x-modal>
