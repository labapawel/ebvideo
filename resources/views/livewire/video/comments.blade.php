<div>
@if (! $this->commentsEnabled)
    {{-- Komentarze wyłączone w konfiguracji (FEATURE_COMMENTS=false) --}}
@else
<div class="surface-card p-5 sm:p-7">
    <div class="flex items-center justify-between border-b border-obsidian-edge/80 pb-4">
        <div>
            <p class="eyebrow mb-1">{{ __('Dyskusja') }}</p>
            <h2 class="text-subheading font-normal text-quartz">
                {{ __('Komentarze') }} <span class="text-ash">({{ number_format($commentsCount, 0, ',', ' ') }})</span>
            </h2>
        </div>
    </div>

    @if ($this->canInteract)
        <form wire:submit="addComment" class="mt-5 flex items-start gap-3.5">
            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-pill border border-sapphire/40 bg-cobalt text-body-sm font-medium uppercase text-quartz">
                {{ mb_substr(auth()->user()->name, 0, 1) }}
            </span>

            <div class="min-w-0 flex-1">
                <textarea
                    wire:model="body"
                    rows="2"
                    placeholder="{{ __('Dodaj komentarz...') }}"
                    class="field"
                ></textarea>

                @error('body')
                    <p class="mt-1 text-caption text-frosted-lilac">{{ $message }}</p>
                @enderror

                <div class="mt-3 flex justify-end">
                    <button
                        type="submit"
                        wire:loading.attr="disabled"
                        class="pill-solid !px-5 !py-2 !text-body-sm disabled:opacity-50"
                    >
                        {{ __('Opublikuj') }}
                    </button>
                </div>
            </div>
        </form>
    @else
        <p class="mt-5 rounded-card border border-obsidian-edge bg-void/60 px-4 py-3 text-body-sm text-ash">
            <a href="{{ route('login') }}" class="text-frosted-lilac hover:underline">{{ __('Zaloguj się') }}</a>,
            {{ __('aby dodać komentarz.') }}
        </p>
    @endif

    <div class="mt-8 space-y-6">
        @forelse ($comments as $comment)
            <div class="flex items-start gap-3.5">
                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-pill border border-sapphire/30 bg-cobalt text-caption font-medium uppercase text-quartz">
                    {{ mb_substr($comment->user?->name ?? '?', 0, 1) }}
                </span>

                <div class="min-w-0 flex-1">
                    <p class="text-body-sm">
                        <span class="font-medium text-quartz">{{ $comment->user?->name ?? __('Użytkownik usunięty') }}</span>
                        <span class="ms-2 text-caption text-ash">{{ $comment->created_at?->diffForHumans() }}</span>
                    </p>

                    @if ($editingId === $comment->id)
                        <form wire:submit="updateComment" class="mt-2">
                            <textarea
                                wire:model="editBody"
                                rows="2"
                                class="field"
                            ></textarea>

                            @error('editBody')
                                <p class="mt-1 text-caption text-frosted-lilac">{{ $message }}</p>
                            @enderror

                            <div class="mt-2 flex gap-2">
                                <button type="submit" class="pill-solid !px-4 !py-1.5 !text-caption">{{ __('Zapisz') }}</button>
                                <button type="button" wire:click="cancelEdit" class="pill-quiet !px-4 !py-1.5 !text-caption">{{ __('Anuluj') }}</button>
                            </div>
                        </form>
                    @else
                        <p class="mt-1.5 whitespace-pre-line text-body-sm text-mist leading-relaxed">{{ $comment->body }}</p>

                        <div class="mt-2 flex flex-wrap items-center gap-4 text-caption text-ash">
                            @if ($this->canInteract)
                                <button type="button" wire:click="startReply({{ $comment->id }})" class="hover:text-quartz">{{ __('Odpowiedz') }}</button>
                            @endif

                            @can('update', $comment)
                                <button type="button" wire:click="startEdit({{ $comment->id }})" class="hover:text-quartz">{{ __('Edytuj') }}</button>
                            @endcan

                            @can('delete', $comment)
                                <button
                                    type="button"
                                    wire:click="deleteComment({{ $comment->id }})"
                                    wire:confirm="{{ __('Usunąć ten komentarz wraz z odpowiedziami?') }}"
                                    class="text-ash hover:text-quartz"
                                >
                                    {{ __('Usuń') }}
                                </button>
                            @endcan
                        </div>
                    @endif

                    {{-- Formularz odpowiedzi --}}
                    @if ($replyingTo === $comment->id)
                        <form wire:submit="addReply" class="mt-3">
                            <textarea
                                wire:model="replyBody"
                                rows="2"
                                placeholder="{{ __('Twoja odpowiedź...') }}"
                                class="field"
                            ></textarea>

                            @error('replyBody')
                                <p class="mt-1 text-caption text-frosted-lilac">{{ $message }}</p>
                            @enderror

                            <div class="mt-2 flex gap-2">
                                <button type="submit" class="pill-solid !px-4 !py-1.5 !text-caption">{{ __('Odpowiedz') }}</button>
                                <button type="button" wire:click="cancelReply" class="pill-quiet !px-4 !py-1.5 !text-caption">{{ __('Anuluj') }}</button>
                            </div>
                        </form>
                    @endif

                    @if ($comment->replies->isNotEmpty())
                        <div class="mt-4 space-y-4 border-s border-obsidian-edge ps-4">
                            @foreach ($comment->replies as $reply)
                                <div class="flex items-start gap-3">
                                    <span class="grid h-7 w-7 shrink-0 place-items-center rounded-pill border border-sapphire/30 bg-cobalt text-[11px] font-medium uppercase text-quartz">
                                        {{ mb_substr($reply->user?->name ?? '?', 0, 1) }}
                                    </span>

                                    <div class="min-w-0 flex-1">
                                        <p class="text-body-sm">
                                            <span class="font-medium text-quartz">{{ $reply->user?->name ?? __('Użytkownik usunięty') }}</span>
                                            <span class="ms-2 text-caption text-ash">{{ $reply->created_at?->diffForHumans() }}</span>
                                        </p>

                                        @if ($editingId === $reply->id)
                                            <form wire:submit="updateComment" class="mt-2">
                                                <textarea
                                                    wire:model="editBody"
                                                    rows="2"
                                                    class="field"
                                                ></textarea>

                                                @error('editBody')
                                                    <p class="mt-1 text-caption text-frosted-lilac">{{ $message }}</p>
                                                @enderror

                                                <div class="mt-2 flex gap-2">
                                                    <button type="submit" class="pill-solid !px-4 !py-1.5 !text-caption">{{ __('Zapisz') }}</button>
                                                    <button type="button" wire:click="cancelEdit" class="pill-quiet !px-4 !py-1.5 !text-caption">{{ __('Anuluj') }}</button>
                                                </div>
                                            </form>
                                        @else
                                            <p class="mt-1 whitespace-pre-line text-body-sm text-mist leading-relaxed">{{ $reply->body }}</p>

                                            <div class="mt-1.5 flex flex-wrap items-center gap-3 text-caption text-ash">
                                                @can('update', $reply)
                                                    <button type="button" wire:click="startEdit({{ $reply->id }})" class="hover:text-quartz">{{ __('Edytuj') }}</button>
                                                @endcan

                                                @can('delete', $reply)
                                                    <button
                                                        type="button"
                                                        wire:click="deleteComment({{ $reply->id }})"
                                                        wire:confirm="{{ __('Usunąć tę odpowiedź?') }}"
                                                        class="hover:text-quartz"
                                                    >
                                                        {{ __('Usuń') }}
                                                    </button>
                                                @endcan
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        @empty
            <p class="text-body-sm text-ash">{{ __('Nikt jeszcze nie skomentował tego filmu.') }}</p>
        @endforelse
    </div>

    @if ($comments->hasPages())
        <div class="mt-6">
            {{ $comments->links() }}
        </div>
    @endif
</div>
@endif
</div>
