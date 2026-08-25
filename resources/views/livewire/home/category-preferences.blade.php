<div class="mx-auto max-w-4xl space-y-8">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="eyebrow mb-1">{{ __('Personalizacja') }}</p>
            <h1 class="text-heading font-medium text-quartz">{{ __('Dostosuj kategorie') }}</h1>
            <p class="mt-2 max-w-prose text-body-sm text-ash">
                {{ __('Przeciągaj kategorie, aby ustalić ich kolejność na stronie głównej. Możesz też ukryć te, których nie chcesz oglądać.') }}
            </p>
        </div>
        <button
            type="button"
            wire:click="resetDefaults"
            wire:confirm="{{ __('Czy na pewno chcesz przywrócić domyślny układ i widoczność wszystkich kategorii?') }}"
            class="pill-quiet self-start sm:self-auto"
        >
            <svg class="h-4 w-4 text-ash" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
            </svg>
            {{ __('Przywróć domyślne') }}
        </button>
    </div>

    @if ($feedbackMessage)
        <div
            x-data="{ show: true }"
            x-show="show"
            x-init="setTimeout(() => show = false, 4000)"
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

    @if ($categories->isNotEmpty())
        <div
            x-data="{
                init() {
                    if (window.Sortable) {
                        new window.Sortable(this.$refs.sortableList, {
                            handle: '.drag-handle',
                            animation: 150,
                            ghostClass: 'opacity-40',
                            onEnd: () => {
                                const ids = Array.from(this.$refs.sortableList.children)
                                    .map(el => el.getAttribute('data-id'))
                                    .filter(Boolean);
                                this.$wire.reorder(ids);
                            }
                        });
                    }
                }
            }"
            class="rounded-card border border-sapphire/40 bg-deep-sea p-4 sm:p-6"
        >
            <ul x-ref="sortableList" class="space-y-2">
                @foreach ($categories as $category)
                    <li
                        data-id="{{ $category->id }}"
                        wire:key="category-pref-{{ $category->id }}"
                        class="flex items-center justify-between gap-4 rounded-card border border-obsidian-edge bg-void/80 px-4 py-3 transition {{ $category->is_hidden ? 'opacity-45 bg-ink' : 'hover:border-sapphire/60' }}"
                    >
                        <div class="flex min-w-0 items-center gap-3">
                            <button
                                type="button"
                                class="drag-handle cursor-grab p-1 text-ash transition hover:text-quartz active:cursor-grabbing"
                                title="{{ __('Przeciągnij aby zmienić kolejność') }}"
                            >
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 9h16.5m-16.5 6h16.5" />
                                </svg>
                            </button>

                            <div class="grid h-8 w-8 shrink-0 place-items-center rounded-pill border border-sapphire/30 bg-cobalt text-caption font-medium text-ash">
                                #
                            </div>

                            <div class="min-w-0">
                                <span class="block truncate text-body-sm font-medium text-quartz">
                                    {{ $category->name }}
                                </span>
                                @if ($category->description)
                                    <span class="block truncate text-caption text-ash">
                                        {{ $category->description }}
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="flex shrink-0 items-center gap-3">
                            <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                                <input
                                    type="checkbox"
                                    wire:click="toggleVisibility({{ $category->id }})"
                                    @checked(! $category->is_hidden)
                                    class="h-4 w-4 rounded border-obsidian-edge bg-ink text-signal-blue focus:ring-signal-blue cursor-pointer"
                                >
                                <span class="text-caption font-medium {{ $category->is_hidden ? 'text-ash' : 'text-quartz' }}">
                                    {{ $category->is_hidden ? __('Ukryta') : __('Widoczna') }}
                                </span>
                            </label>
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>
    @else
        <div class="rounded-card border border-dashed border-obsidian-edge bg-void/50 p-12 text-center">
            <svg class="mx-auto h-10 w-10 text-ash" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="m15.75 10.5 4.72-4.72a.75.75 0 0 1 1.28.53v11.38a.75.75 0 0 1-1.28.53l-4.72-4.72M4.5 18.75h9a2.25 2.25 0 0 0 2.25-2.25v-9a2.25 2.25 0 0 0-2.25-2.25h-9A2.25 2.25 0 0 0 2.25 7.5v9a2.25 2.25 0 0 0 2.25 2.25Z" />
            </svg>
            <h3 class="mt-3 text-body font-medium text-quartz">{{ __('Brak kategorii w systemie') }}</h3>
            <p class="mt-1 text-body-sm text-ash">{{ __('Nie utworzono jeszcze żadnych kategorii do personalizacji.') }}</p>
        </div>
    @endif
</div>
