<div class="mx-auto max-w-7xl space-y-8">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between border-b border-obsidian-edge pb-6">
        <div>
            <p class="eyebrow mb-1">{{ __('Panel administratora') }}</p>
            <h1 class="text-heading font-medium text-quartz">{{ __('Zarządzanie użytkownikami') }}</h1>
            <p class="mt-1 text-body-sm text-ash">
                {{ __('Przeglądaj zarejestrowanych użytkowników serwisu. Możesz blokować konta lub trwale je usuwać wraz ze wszystkimi filmami.') }}
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <a href="{{ route('admin.videos') }}" class="pill-quiet">
                {{ __('Filmy') }}
            </a>
            <a href="{{ route('admin.categories') }}" class="pill-quiet">
                {{ __('Kategorie') }}
            </a>
        </div>
    </div>

    @if ($feedbackMessage)
        <div
            x-data="{ show: true }"
            x-show="show"
            x-init="setTimeout(() => show = false, 5000)"
            class="flex items-center justify-between rounded-card border border-sapphire/50 bg-cobalt px-4 py-3 text-body-sm text-quartz"
        >
            <div class="flex items-center gap-2">
                <svg class="h-4 w-4 shrink-0 text-frosted-lilac" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                </svg>
                <span>{{ $feedbackMessage }}</span>
            </div>
            <button type="button" @click="show = false" class="text-ash hover:text-quartz">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
    @endif

    {{-- Filtry i wyszukiwarka --}}
    <div class="surface-card p-4 sm:p-6 grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div>
            <label class="block text-caption font-medium uppercase text-ash mb-1.5">{{ __('Szukaj użytkownika') }}</label>
            <input
                type="text"
                wire:model.live.debounce.300ms="search"
                placeholder="{{ __('Imię, nazwisko lub e-mail...') }}"
                class="field !py-2 !text-body-sm"
            >
        </div>

        <div>
            <label class="block text-caption font-medium uppercase text-ash mb-1.5">{{ __('Status blokady') }}</label>
            <select wire:model.live="blockedFilter" class="field !py-2 !text-body-sm">
                <option value="">{{ __('Wszyscy użytkownicy') }}</option>
                <option value="active">{{ __('Tylko aktywni') }}</option>
                <option value="blocked">{{ __('Tylko zablokowani') }}</option>
            </select>
        </div>

        <div>
            <label class="block text-caption font-medium uppercase text-ash mb-1.5">{{ __('Rola') }}</label>
            <select wire:model.live="adminFilter" class="field !py-2 !text-body-sm">
                <option value="">{{ __('Wszystkie role') }}</option>
                <option value="admin">{{ __('Administratorzy') }}</option>
                <option value="user">{{ __('Zwykli użytkownicy') }}</option>
            </select>
        </div>
    </div>

    {{-- Tabela użytkowników --}}
    @if ($users->isNotEmpty())
        <div class="surface-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-body-sm text-mist">
                    <thead class="border-b border-obsidian-edge bg-void/60 text-caption font-medium uppercase text-ash">
                        <tr>
                            <th class="px-6 py-4">{{ __('Użytkownik') }}</th>
                            <th class="px-6 py-4">{{ __('Rola') }}</th>
                            <th class="px-6 py-4">{{ __('Status') }}</th>
                            <th class="px-6 py-4">{{ __('Wgranych filmów') }}</th>
                            <th class="px-6 py-4">{{ __('Komentarzy') }}</th>
                            <th class="px-6 py-4">{{ __('Data rejestracji') }}</th>
                            <th class="px-6 py-4 text-right">{{ __('Akcje') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-obsidian-edge/50">
                        @foreach ($users as $user)
                            <tr class="transition hover:bg-cobalt/40 {{ $user->is_blocked ? 'bg-danger/15' : '' }}" wire:key="admin-user-{{ $user->id }}">
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-pill border border-sapphire/40 bg-cobalt text-caption font-medium uppercase text-quartz">
                                            {{ mb_substr($user->name, 0, 1) }}
                                        </span>
                                        <div class="min-w-0">
                                            <div class="font-medium text-quartz flex items-center gap-2">
                                                <span>{{ $user->name }}</span>
                                                @if ($user->id === auth()->id())
                                                    <span class="rounded-pill bg-signal-blue/20 px-2 py-0.2 text-[10px] font-medium text-frosted-lilac border border-signal-blue/30">{{ __('Ty') }}</span>
                                                @endif
                                            </div>
                                            <div class="text-caption text-ash">{{ $user->email }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    @if ($user->is_admin)
                                        <span class="inline-flex items-center rounded-pill px-2.5 py-0.5 text-caption font-medium border border-signal-blue/40 bg-cobalt text-quartz">
                                            {{ __('Administrator') }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center rounded-pill px-2.5 py-0.5 text-caption font-medium border border-obsidian-edge bg-void text-ash">
                                            {{ __('Użytkownik') }}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-6 py-4">
                                    @if ($user->is_blocked)
                                        <span class="inline-flex items-center rounded-pill px-2.5 py-0.5 text-caption font-medium bg-danger/15 text-danger border border-danger/40">
                                            {{ __('Zablokowany') }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 text-caption text-quartz">
                                            <span class="h-1.5 w-1.5 rounded-full bg-success"></span>
                                            {{ __('Aktywny') }}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 font-mono text-caption text-ash">
                                    {{ $user->videos_count }}
                                </td>
                                <td class="px-6 py-4 font-mono text-caption text-ash">
                                    {{ $user->comments_count }}
                                </td>
                                <td class="px-6 py-4 text-caption text-ash">
                                    {{ $user->created_at->format('d.m.Y H:i') }}
                                </td>
                                <td class="px-6 py-4 text-right">
                                    @if ($user->id !== auth()->id())
                                        <div class="flex items-center justify-end gap-2">
                                            <button
                                                type="button"
                                                wire:click="toggleBlock({{ $user->id }})"
                                                class="pill-quiet !px-3 !py-1 !text-caption {{ $user->is_blocked ? '!border-success/40 text-success hover:!bg-success/15' : '!border-warning/40 text-warning hover:!bg-warning/15' }}"
                                            >
                                                {{ $user->is_blocked ? __('Odblokuj profil') : __('Zablokuj profil') }}
                                            </button>
                                            <button
                                                type="button"
                                                wire:click="deleteUser({{ $user->id }})"
                                                wire:confirm="{{ __('Czy na pewno chcesz TRWALE usunąć konto użytkownika „:name” wraz ze wszystkimi jego filmami i komentarzami?', ['name' => $user->name]) }}"
                                                class="pill-quiet !px-3 !py-1 !text-caption !border-danger/40 text-danger hover:!bg-danger/15"
                                            >
                                                {{ __('Usuń profil') }}
                                            </button>
                                        </div>
                                    @else
                                        <span class="text-caption text-ash italic">{{ __('Twoje konto') }}</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-obsidian-edge p-4">
                {{ $users->links() }}
            </div>
        </div>
    @else
        <div class="surface-card p-12 text-center">
            <h3 class="text-body font-medium text-quartz">{{ __('Brak użytkowników spełniających kryteria') }}</h3>
            <p class="mt-1 text-body-sm text-ash">{{ __('Zmień filtry lub frazę wyszukiwania.') }}</p>
        </div>
    @endif
</div>
