<div class="space-y-8">
    <div class="flex flex-col gap-4 border-b border-obsidian-edge pb-6 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="eyebrow mb-1">{{ __('Panel twórcy') }}</p>
            <h1 class="text-heading font-medium text-quartz">{{ __('Moje filmy') }}</h1>
            <p class="mt-1 text-body-sm text-ash">{{ __('Zarządzaj swoimi materiałami wideo, sprawdzaj status przetwarzania i edytuj dane.') }}</p>
        </div>

        <div class="flex items-center gap-3">
            <a
                href="{{ route('videos.upload') }}"
                class="pill-solid !px-5 !py-2.5"
            >
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                {{ __('Wgraj film') }}
            </a>
        </div>
    </div>

    @if (session('status'))
        <div class="rounded-card border border-sapphire/50 bg-cobalt p-4 text-body-sm font-medium text-quartz">
            {{ session('status') }}
        </div>
    @endif

    {{-- Wyszukiwarka w moich filmach --}}
    <div class="flex items-center justify-between gap-4">
        <div class="w-full max-w-sm">
            <input
                type="text"
                wire:model.live.debounce.300ms="search"
                placeholder="{{ __('Szukaj w swoich filmach...') }}"
                class="field !rounded-pill"
            >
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
                            <th class="px-6 py-4">{{ __('Kategoria') }}</th>
                            <th class="px-6 py-4">{{ __('Widoczność') }}</th>
                            <th class="px-6 py-4">{{ __('Status') }}</th>
                            <th class="px-6 py-4">{{ __('Wyświetlenia') }}</th>
                            <th class="px-6 py-4">{{ __('Data dodania') }}</th>
                            <th class="px-6 py-4 text-right">{{ __('Akcje') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-obsidian-edge/50">
                        @foreach ($videos as $video)
                            <tr class="transition hover:bg-cobalt/40">
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <div class="h-14 w-24 flex-shrink-0 overflow-hidden rounded-card border border-sapphire/30 bg-ink">
                                            @if ($video->thumbnail_path)
                                                <img src="{{ $video->thumbnailUrl() }}" alt="{{ $video->title }}" class="h-full w-full object-cover">
                                            @else
                                                <div class="flex h-full w-full items-center justify-center text-[10px] text-ash">{{ __('Brak miniatury') }}</div>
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
                                    <span class="text-caption text-mist">{{ $video->category?->name ?? '-' }}</span>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="inline-flex items-center rounded-pill px-2.5 py-0.5 text-caption font-medium border border-obsidian-edge bg-void text-mist">
                                        {{ $video->visibility->label() }}
                                    </span>
                                </td>
                                <td class="px-6 py-4">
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
                                </td>
                                <td class="px-6 py-4 font-mono text-caption text-ash">
                                    {{ number_format($video->views_count, 0, ',', ' ') }}
                                </td>
                                <td class="px-6 py-4 text-caption text-ash">
                                    {{ $video->created_at->format('d.m.Y H:i') }}
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <div class="flex justify-end gap-2">
                                        <a
                                            href="{{ route('videos.notes', $video) }}"
                                            class="pill-quiet !px-3.5 !py-1 !text-caption"
                                        >
                                            {{ __('Opisy') }}
                                        </a>
                                        <a
                                            href="{{ route('videos.chapters', $video) }}"
                                            class="pill-quiet !px-3.5 !py-1 !text-caption"
                                        >
                                            {{ __('Rozdziały') }}
                                        </a>
                                        <a
                                            href="{{ route('videos.edit', $video) }}"
                                            class="pill-quiet !px-3.5 !py-1 !text-caption"
                                        >
                                            {{ __('Edytuj') }}
                                        </a>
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
            <svg class="mx-auto h-10 w-10 text-ash" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="m15.75 10.5 4.72-4.72a.75.75 0 0 1 1.28.53v11.38a.75.75 0 0 1-1.28.53l-4.72-4.72M4.5 18.75h9a2.25 2.25 0 0 0 2.25-2.25v-9a2.25 2.25 0 0 0-2.25-2.25h-9A2.25 2.25 0 0 0 2.25 7.5v9a2.25 2.25 0 0 0 2.25 2.25Z" />
            </svg>
            <h3 class="mt-3 text-body font-medium text-quartz">{{ __('Brak filmów') }}</h3>
            <p class="mt-1 text-body-sm text-ash">{{ __('Nie wgrałeś jeszcze żadnego materiału wideo.') }}</p>
            <div class="mt-6">
                <a
                    href="{{ route('videos.upload') }}"
                    class="pill-solid"
                >
                    {{ __('Wgraj swój pierwszy film') }}
                </a>
            </div>
        </div>
    @endif
</div>
