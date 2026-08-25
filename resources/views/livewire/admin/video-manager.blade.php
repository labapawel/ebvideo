<div class="mx-auto max-w-7xl space-y-8">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between border-b border-obsidian-edge pb-6">
        <div>
            <p class="eyebrow mb-1">{{ __('Panel administratora') }}</p>
            <h1 class="text-heading font-medium text-quartz">{{ __('Zarządzanie filmami') }}</h1>
            <p class="mt-1 text-body-sm text-ash">
                {{ __('Przeglądaj wszystkie materiały wideo w serwisie. Możesz blokować nieodpowiednie filmy oraz trwale je usuwać.') }}
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <a href="{{ route('admin.users') }}" class="pill-quiet">
                {{ __('Użytkownicy') }}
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
    <div class="surface-card p-4 sm:p-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div>
            <label class="block text-caption font-medium uppercase text-ash mb-1.5">{{ __('Szukaj') }}</label>
            <input
                type="text"
                wire:model.live.debounce.300ms="search"
                placeholder="{{ __('Tytuł lub opis...') }}"
                class="field !py-2 !text-body-sm"
            >
        </div>

        <div>
            <label class="block text-caption font-medium uppercase text-ash mb-1.5">{{ __('Kategoria') }}</label>
            <select wire:model.live="categoryFilter" class="field !py-2 !text-body-sm">
                <option value="">{{ __('Wszystkie kategorie') }}</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-caption font-medium uppercase text-ash mb-1.5">{{ __('Status przetwarzania') }}</label>
            <select wire:model.live="statusFilter" class="field !py-2 !text-body-sm">
                <option value="">{{ __('Wszystkie statusy') }}</option>
                @foreach ($statuses as $st)
                    <option value="{{ $st->value }}">{{ $st->label() }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-caption font-medium uppercase text-ash mb-1.5">{{ __('Blokada') }}</label>
            <select wire:model.live="blockedFilter" class="field !py-2 !text-body-sm">
                <option value="">{{ __('Wszystkie filmy') }}</option>
                <option value="active">{{ __('Tylko aktywne') }}</option>
                <option value="blocked">{{ __('Tylko zablokowane') }}</option>
            </select>
        </div>
    </div>

    {{-- Tabela filmów --}}
    @if ($videos->isNotEmpty())
        <div class="surface-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-body-sm text-mist">
                    <thead class="border-b border-obsidian-edge bg-void/60 text-caption font-medium uppercase text-ash">
                        <tr>
                            <th class="px-6 py-4">{{ __('Wideo') }}</th>
                            <th class="px-6 py-4">{{ __('Autor') }}</th>
                            <th class="px-6 py-4">{{ __('Kategoria') }}</th>
                            <th class="px-6 py-4">{{ __('Widoczność') }}</th>
                            <th class="px-6 py-4">{{ __('Status / Blokada') }}</th>
                            <th class="px-6 py-4">{{ __('Wyświetlenia') }}</th>
                            <th class="px-6 py-4">{{ __('Data') }}</th>
                            <th class="px-6 py-4 text-right">{{ __('Akcje') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-obsidian-edge/50">
                        @foreach ($videos as $video)
                            <tr class="transition hover:bg-cobalt/40 {{ $video->is_blocked ? 'bg-danger/15' : '' }}" wire:key="admin-video-{{ $video->id }}">
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <div class="h-14 w-24 flex-shrink-0 overflow-hidden rounded-card border border-sapphire/30 bg-ink relative">
                                            @if ($video->thumbnail_path)
                                                <img src="{{ $video->thumbnailUrl() }}" alt="{{ $video->title }}" class="h-full w-full object-cover">
                                            @else
                                                <div class="flex h-full w-full items-center justify-center text-[10px] text-ash">{{ __('Brak miniatury') }}</div>
                                            @endif
                                            @if ($video->is_blocked)
                                                <div class="absolute inset-0 bg-danger/15 flex items-center justify-center text-[10px] font-bold uppercase text-white tracking-wider">
                                                    {{ __('Zablokowany') }}
                                                </div>
                                            @endif
                                        </div>
                                        <div class="min-w-0">
                                            <a href="{{ route('videos.show', $video) }}" class="line-clamp-1 font-medium text-quartz transition hover:text-frosted-lilac">
                                                {{ $video->title }}
                                            </a>
                                            <span class="font-mono text-caption text-ash">{{ $video->durationForHumans() }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="font-medium text-quartz">{{ $video->user?->name ?? __('Nieznany') }}</div>
                                    <div class="text-caption text-ash">{{ $video->user?->email }}</div>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="text-caption text-mist">{{ $video->category?->name ?? '-' }}</span>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="inline-flex items-center rounded-pill px-2.5 py-0.5 text-caption font-medium border border-obsidian-edge bg-void text-mist">
                                        {{ $video->visibility->label() }}
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="space-y-1">
                                        <div>
                                            @php
                                                $status = $video->processing_status;
                                            @endphp
                                            <span class="inline-flex items-center gap-1.5 text-caption font-medium
                                                {{ $status === \App\Enums\VideoProcessingStatus::COMPLETED ? 'text-quartz' : '' }}
                                                {{ $status === \App\Enums\VideoProcessingStatus::PROCESSING ? 'text-frosted-lilac animate-pulse' : '' }}
                                                {{ $status === \App\Enums\VideoProcessingStatus::PENDING ? 'text-ash' : '' }}
                                                {{ $status === \App\Enums\VideoProcessingStatus::FAILED ? 'text-mist' : '' }}
                                            ">
                                                <span class="h-1.5 w-1.5 rounded-full {{ $status === \App\Enums\VideoProcessingStatus::PROCESSING ? 'bg-signal-blue' : 'bg-current' }}"></span>
                                                {{ $status->label() }}
                                            </span>
                                        </div>
                                        @if ($video->is_blocked)
                                            <span class="inline-flex items-center rounded-pill px-2 py-0.5 text-[11px] font-medium bg-danger/15 text-danger border border-danger/40">
                                                {{ __('Zablokowany') }}
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-6 py-4 font-mono text-caption text-ash">
                                    {{ number_format($video->views_count, 0, ',', ' ') }}
                                </td>
                                <td class="px-6 py-4 text-caption text-ash">
                                    {{ $video->created_at->format('d.m.Y H:i') }}
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <a
                                            href="{{ route('videos.edit', $video) }}"
                                            class="pill-quiet !px-3 !py-1 !text-caption"
                                        >
                                            {{ __('Edytuj') }}
                                        </a>
                                        <button
                                            type="button"
                                            wire:click="toggleBlock({{ $video->id }})"
                                            class="pill-quiet !px-3 !py-1 !text-caption {{ $video->is_blocked ? '!border-success/40 text-success hover:!bg-success/15' : '!border-warning/40 text-warning hover:!bg-warning/15' }}"
                                        >
                                            {{ $video->is_blocked ? __('Odblokuj') : __('Zablokuj') }}
                                        </button>
                                        <button
                                            type="button"
                                            wire:click="deleteVideo({{ $video->id }})"
                                            wire:confirm="{{ __('Czy na pewno chcesz TRWALE i bezpowrotnie usunąć ten film wraz ze wszystkimi plikami z serwera?') }}"
                                            class="pill-quiet !px-3 !py-1 !text-caption !border-danger/40 text-danger hover:!bg-danger/15"
                                        >
                                            {{ __('Usuń') }}
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-obsidian-edge p-4">
                {{ $videos->links() }}
            </div>
        </div>
    @else
        <div class="surface-card p-12 text-center">
            <h3 class="text-body font-medium text-quartz">{{ __('Brak filmów spełniających kryteria') }}</h3>
            <p class="mt-1 text-body-sm text-ash">{{ __('Zmień filtry lub frazę wyszukiwania.') }}</p>
        </div>
    @endif
</div>
