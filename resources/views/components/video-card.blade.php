@props([
    'video',
    'progress' => null,
])

@php
    $thumbnailUrl = $video->thumbnailUrl();
    $duration = $video->durationForHumans();
    $authorName = $video->user?->name ?? __('Anonim');
    $progressPercent = null;

    if ($progress !== null && $video->duration_seconds > 0) {
        $seconds = is_numeric($progress) ? (int) $progress : ($progress->progress_seconds ?? 0);
        $progressPercent = min(100, max(0, round(($seconds / $video->duration_seconds) * 100)));
    }
@endphp

{{-- Karta wideo – wg style.md: 12px radius, obrys Obsidian Edge, ciezki ciemny cien.
     Poswiata (outer glow) jest w tym systemie zakazana – elewacje buduje cien. --}}
<div {{ $attributes->merge(['class' => 'group flex flex-col']) }}>
    <a
        href="{{ route('videos.show', $video) }}"
        class="relative aspect-video w-full overflow-hidden rounded-card border border-obsidian-edge bg-deep-sea transition duration-200 group-hover:border-sapphire group-hover:shadow-card"
    >
        @if ($thumbnailUrl)
            <img
                src="{{ $thumbnailUrl }}"
                alt="{{ $video->title }}"
                loading="lazy"
                class="h-full w-full object-cover transition duration-300 group-hover:scale-105"
            />
        @else
            <div class="flex h-full w-full items-center justify-center bg-deep-sea text-ash">
                <svg class="h-10 w-10 transition duration-300 group-hover:scale-110 group-hover:text-frosted-lilac" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m15.75 10.5 4.72-4.72a.75.75 0 0 1 1.28.53v11.38a.75.75 0 0 1-1.28.53l-4.72-4.72M4.5 18.75h9a2.25 2.25 0 0 0 2.25-2.25v-9a2.25 2.25 0 0 0-2.25-2.25h-9A2.25 2.25 0 0 0 2.25 7.5v9a2.25 2.25 0 0 0 2.25 2.25Z" />
                </svg>
            </div>
        @endif

        {{-- Czas trwania --}}
        @if ($video->duration_seconds > 0)
            <span class="absolute bottom-2 right-2 rounded-pill bg-void/85 px-2 py-0.5 font-mono text-[11px] font-medium text-quartz backdrop-blur-sm">
                {{ $duration }}
            </span>
        @endif

        {{-- Pasek postepu – wypelnienie w akcencie Signal Blue --}}
        @if ($progressPercent !== null && $progressPercent > 0)
            <div class="absolute bottom-0 left-0 right-0 h-1 bg-obsidian-edge">
                <div class="h-full bg-signal-blue transition-all duration-300" style="width: {{ $progressPercent }}%;"></div>
            </div>
        @endif
    </a>

    <div class="mt-3 flex items-start gap-3">
        <div class="grid h-8 w-8 shrink-0 place-items-center rounded-pill border border-cobalt-edge bg-cobalt text-caption font-medium uppercase text-quartz">
            {{ mb_substr($authorName, 0, 1) }}
        </div>

        <div class="min-w-0 flex-1">
            <h3 class="text-body-sm font-medium leading-snug text-quartz group-hover:text-frosted-lilac">
                <a href="{{ route('videos.show', $video) }}" class="line-clamp-2 focus:outline-none" title="{{ $video->title }}">
                    {{ $video->title }}
                </a>
            </h3>

            <p class="mt-1 truncate text-caption text-mist">
                {{ $authorName }}
            </p>

            <div class="mt-0.5 flex items-center gap-1.5 text-caption text-ash">
                <span>{{ number_format($video->views_count, 0, '', ' ') }} {{ trans_choice('wyświetlenie|wyświetlenia|wyświetleń', $video->views_count) }}</span>
                <span>•</span>
                <span>{{ $video->created_at?->diffForHumans() }}</span>
            </div>
        </div>
    </div>
</div>
