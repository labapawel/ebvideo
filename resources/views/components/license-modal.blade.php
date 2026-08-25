<x-modal name="license-modal" maxWidth="2xl" id="modal-license-modal">
    <div class="p-6 sm:p-8">
        {{-- Nagłówek okna --}}
        <div class="flex items-center justify-between border-b border-obsidian-edge pb-4 mb-6">
            <div class="flex items-center gap-3">
                <div class="grid h-10 w-10 shrink-0 place-items-center rounded-pill bg-cobalt text-frosted-lilac border border-sapphire">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z" />
                    </svg>
                </div>
                <div>
                    <h2 class="text-heading-sm font-medium text-quartz">
                        {{ __('Licencja MIT') }}
                    </h2>
                    <p class="text-caption text-ash">
                        {{ config('app.name', 'myTube') }} &bull; {{ __('Warunki korzystania z oprogramowania typu Open Source') }}
                    </p>
                </div>
            </div>

            <button
                type="button"
                x-on:click="$dispatch('close')"
                onclick="window.closeModal ? window.closeModal('license-modal') : (document.getElementById('modal-license-modal').style.display='none')"
                class="rounded-pill p-2 text-ash hover:bg-cobalt hover:text-quartz transition"
                aria-label="{{ __('Zamknij') }}"
            >
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        {{-- Treść licencji --}}
        <div class="space-y-4">
            <div class="rounded-card border border-sapphire/40 bg-deep-sea/70 p-4 text-quartz text-body-sm">
                <p>
                    {{ __('Projekt udostępniany jest na zasadach licencji :license. Kod źródłowy jest dostępny w serwisie GitHub.', ['license' => 'MIT']) }}
                </p>
            </div>

            <div class="rounded-card border border-obsidian-edge bg-void/80 p-4 font-mono text-caption text-mist leading-relaxed select-all overflow-x-auto">
                <p class="font-semibold text-quartz">MIT License</p>
                <p class="mt-2 text-ash">Copyright (c) {{ date('Y') }} Paweł Łaba (ebTech)</p>
                <p class="mt-4">
                    Permission is hereby granted, free of charge, to any person obtaining a copy
                    of this software and associated documentation files (the "Software"), to deal
                    in the Software without restriction, including without limitation the rights
                    to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
                    copies of the Software, and to permit persons to whom the Software is
                    furnished to do so, subject to the following conditions:
                </p>
                <p class="mt-3">
                    The above copyright notice and this permission notice shall be included in all
                    copies or substantial portions of the Software.
                </p>
                <p class="mt-3 text-slate">
                    THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
                    IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
                    FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
                    AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
                    LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
                    OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE
                    SOFTWARE.
                </p>
            </div>
        </div>

        {{-- Stopka okna --}}
        <div class="mt-6 pt-4 border-t border-obsidian-edge flex items-center justify-between">
            <a
                href="https://github.com/labapawel/ebvideo"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex items-center gap-1.5 text-caption font-medium text-frosted-lilac hover:text-quartz transition hover:underline"
            >
                <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24">
                    <path fill-rule="evenodd" clip-rule="evenodd" d="M12 2C6.477 2 2 6.484 2 12.017c0 4.425 2.865 8.18 6.839 9.504.5.092.682-.217.682-.483 0-.237-.008-.868-.013-1.703-2.782.605-3.369-1.343-3.369-1.343-.454-1.158-1.11-1.466-1.11-1.466-.908-.62.069-.608.069-.608 1.003.07 1.53 1.032 1.53 1.032.892 1.53 2.341 1.088 2.91.832.092-.647.35-1.088.636-1.338-2.22-.253-4.555-1.113-4.555-4.951 0-1.093.39-1.988 1.029-2.688-.103-.253-.446-1.272.098-2.65 0 0 .84-.27 2.75 1.026A9.564 9.564 0 0112 6.844c.85.004 1.705.115 2.504.337 1.909-1.296 2.747-1.027 2.747-1.027.546 1.379.202 2.398.1 2.651.64.7 1.028 1.595 1.028 2.688 0 3.848-2.339 4.695-4.566 4.943.359.309.678.92.678 1.855 0 1.338-.012 2.419-.012 2.747 0 .268.18.58.688.482A10.019 10.019 0 0022 12.017C22 6.484 17.522 2 12 2z" />
                </svg>
                <span>GitHub repository</span>
            </a>

            <x-secondary-button x-on:click="$dispatch('close')" onclick="window.closeModal ? window.closeModal('license-modal') : (document.getElementById('modal-license-modal').style.display='none')">
                {{ __('Zamknij') }}
            </x-secondary-button>
        </div>
    </div>
</x-modal>
