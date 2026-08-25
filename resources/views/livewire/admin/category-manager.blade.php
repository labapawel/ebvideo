<div class="mx-auto max-w-5xl space-y-8">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between border-b border-obsidian-edge pb-6">
        <div>
            <p class="eyebrow mb-1">{{ __('Panel administratora') }}</p>
            <h1 class="text-heading font-medium text-quartz">{{ __('Zarządzanie kategoriami') }}</h1>
            <p class="mt-1 text-body-sm text-ash">
                {{ __('Twórz nowe kategorie, edytuj istniejące lub usuwaj te, do których nie ma przypisanych filmów.') }}
            </p>
        </div>
        <a href="{{ route('categories.preferences') }}" class="pill-quiet self-start sm:self-auto">
            {{ __('Dostosuj widoczność') }}
        </a>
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

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 items-start">
        {{-- Formularz dodawania/edycji --}}
        <div class="surface-card p-6 space-y-6 lg:col-span-1">
            <div class="flex items-center justify-between">
                <h2 class="text-subheading font-medium text-quartz">
                    {{ $editingCategoryId ? __('Edytuj kategorię') : __('Nowa kategoria') }}
                </h2>
                @if ($editingCategoryId)
                    <button type="button" wire:click="resetForm" class="text-caption text-ash hover:text-quartz transition">
                        {{ __('Anuluj') }}
                    </button>
                @endif
            </div>

            <form wire:submit="save" class="space-y-4">
                <div>
                    <label for="name" class="block text-caption font-medium uppercase text-ash">{{ __('Nazwa kategorii') }} <span class="text-frosted-lilac">*</span></label>
                    <input
                        type="text"
                        id="name"
                        wire:model.live.debounce.300ms="name"
                        placeholder="{{ __('np. Gry wideo') }}"
                        class="field mt-1.5"
                    >
                    @error('name') <p class="text-caption text-frosted-lilac mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="slug" class="block text-caption font-medium uppercase text-ash">{{ __('Slug (URL)') }} <span class="text-frosted-lilac">*</span></label>
                    <input
                        type="text"
                        id="slug"
                        wire:model="slug"
                        placeholder="gry-wideo"
                        class="field mt-1.5 font-mono text-body-sm"
                    >
                    @error('slug') <p class="text-caption text-frosted-lilac mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="description" class="block text-caption font-medium uppercase text-ash">{{ __('Opis') }}</label>
                    <textarea
                        id="description"
                        wire:model="description"
                        rows="3"
                        placeholder="{{ __('Krótki opis kategorii...') }}"
                        class="field mt-1.5"
                    ></textarea>
                    @error('description') <p class="text-caption text-frosted-lilac mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="pt-2 flex items-center gap-3">
                    <button type="submit" class="pill-solid w-full justify-center">
                        {{ $editingCategoryId ? __('Zapisz zmiany') : __('Dodaj kategorię') }}
                    </button>
                </div>
            </form>
        </div>

        {{-- Lista istniejących kategorii --}}
        <div class="surface-card overflow-hidden lg:col-span-2">
            <div class="p-4 sm:p-6 border-b border-obsidian-edge flex items-center justify-between">
                <p class="eyebrow">{{ __('Istniejące kategorie (:count)', ['count' => $categories->count()]) }}</p>
            </div>

            @if ($categories->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-body-sm text-mist">
                        <thead class="border-b border-obsidian-edge bg-void/60 text-caption font-medium uppercase text-ash">
                            <tr>
                                <th class="px-6 py-3.5">{{ __('Kategoria') }}</th>
                                <th class="px-6 py-3.5">{{ __('Slug') }}</th>
                                <th class="px-6 py-3.5">{{ __('Filmów') }}</th>
                                <th class="px-6 py-3.5 text-right">{{ __('Akcje') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-obsidian-edge/50">
                            @foreach ($categories as $cat)
                                <tr class="transition hover:bg-cobalt/40 {{ $editingCategoryId === $cat->id ? 'bg-cobalt/60' : '' }}" wire:key="admin-cat-{{ $cat->id }}">
                                    <td class="px-6 py-4">
                                        <div class="font-medium text-quartz">{{ $cat->name }}</div>
                                        @if ($cat->description)
                                            <div class="text-caption text-ash line-clamp-1">{{ $cat->description }}</div>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 font-mono text-caption text-ash">
                                        {{ $cat->slug }}
                                    </td>
                                    <td class="px-6 py-4 font-mono text-caption text-mist">
                                        {{ $cat->videos_count }}
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        <div class="flex items-center justify-end gap-2">
                                            <button
                                                type="button"
                                                wire:click="editCategory({{ $cat->id }})"
                                                class="pill-quiet !px-3 !py-1 !text-caption"
                                            >
                                                {{ __('Edytuj') }}
                                            </button>
                                            @if ($cat->videos_count === 0)
                                                <button
                                                    type="button"
                                                    wire:click="deleteCategory({{ $cat->id }})"
                                                    wire:confirm="{{ __('Czy na pewno chcesz usunąć kategorię „:name”?', ['name' => $cat->name]) }}"
                                                    class="pill-quiet !px-3 !py-1 !text-caption !border-danger/40 text-danger hover:!bg-danger/15"
                                                >
                                                    {{ __('Usuń') }}
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="p-8 text-center text-ash">
                    {{ __('Brak kategorii w systemie. Użyj formularza obok, aby dodać pierwszą.') }}
                </div>
            @endif
        </div>
    </div>
</div>
