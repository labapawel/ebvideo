<div class="flex items-center gap-2">
    @if (! $this->votesEnabled)
        {{-- Oceny wyłączone w konfiguracji (FEATURE_VOTES=false) --}}
    @elseif ($this->canInteract)
        <div class="inline-flex items-center overflow-hidden rounded-pill border border-obsidian-edge bg-void">
            <button
                type="button"
                wire:click="vote('like')"
                wire:loading.attr="disabled"
                class="inline-flex items-center gap-2 px-4 py-2 text-body-sm transition hover:bg-cobalt disabled:opacity-50 {{ $myVote === 'like' ? 'text-frosted-lilac font-medium' : 'text-mist' }}"
                aria-pressed="{{ $myVote === 'like' ? 'true' : 'false' }}"
                title="{{ __('Lubię to') }}"
            >
                <svg class="h-4 w-4" fill="{{ $myVote === 'like' ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.6 10.5 10.5 3a2.4 2.4 0 0 1 2.4 2.4V9h5a2 2 0 0 1 1.96 2.4l-1.3 6.5A2 2 0 0 1 16.6 19.5H6.6m0-9v9m0-9H4.5a1.5 1.5 0 0 0-1.5 1.5v6a1.5 1.5 0 0 0 1.5 1.5h2.1" />
                </svg>
                <span>{{ number_format($likes, 0, ',', ' ') }}</span>
            </button>

            <span class="h-5 w-px bg-obsidian-edge"></span>

            <button
                type="button"
                wire:click="vote('dislike')"
                wire:loading.attr="disabled"
                class="inline-flex items-center gap-2 px-4 py-2 text-body-sm transition hover:bg-cobalt disabled:opacity-50 {{ $myVote === 'dislike' ? 'text-frosted-lilac font-medium' : 'text-mist' }}"
                aria-pressed="{{ $myVote === 'dislike' ? 'true' : 'false' }}"
                title="{{ __('Nie lubię tego') }}"
            >
                <svg class="h-4 w-4 rotate-180" fill="{{ $myVote === 'dislike' ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.6 10.5 10.5 3a2.4 2.4 0 0 1 2.4 2.4V9h5a2 2 0 0 1 1.96 2.4l-1.3 6.5A2 2 0 0 1 16.6 19.5H6.6m0-9v9m0-9H4.5a1.5 1.5 0 0 0-1.5 1.5v6a1.5 1.5 0 0 0 1.5 1.5h2.1" />
                </svg>
                <span>{{ number_format($dislikes, 0, ',', ' ') }}</span>
            </button>
        </div>
    @else
        <div class="inline-flex items-center gap-3 rounded-pill border border-obsidian-edge bg-void px-4 py-2 text-body-sm text-ash">
            <span>{{ number_format($likes, 0, ',', ' ') }} / {{ number_format($dislikes, 0, ',', ' ') }}</span>
            <a href="{{ route('login') }}" class="text-frosted-lilac hover:underline">{{ __('Zaloguj się, aby zagłosować') }}</a>
        </div>
    @endif
</div>
