@props([
    'name',
    'show' => false,
    'maxWidth' => '2xl'
])

@php
$maxWidth = [
    'sm' => 'sm:max-w-sm',
    'md' => 'sm:max-w-md',
    'lg' => 'sm:max-w-lg',
    'xl' => 'sm:max-w-xl',
    '2xl' => 'sm:max-w-2xl',
    '3xl' => 'sm:max-w-3xl',
    '4xl' => 'sm:max-w-4xl',
    '5xl' => 'sm:max-w-5xl',
    '6xl' => 'sm:max-w-6xl',
    '7xl' => 'sm:max-w-7xl',
][$maxWidth] ?? 'sm:max-w-2xl';
@endphp

<div
    {{ $attributes->merge(['class' => 'fixed inset-0 overflow-y-auto px-4 py-6 sm:px-0 z-50']) }}
    id="modal-{{ $name }}"
    data-modal-name="{{ $name }}"
    x-data="{
        show: @js($show),
        focusables() {
            // All focusable element types...
            let selector = 'a, button, input:not([type=\'hidden\']), textarea, select, details, [tabindex]:not([tabindex=\'-1\'])'
            return [...$el.querySelectorAll(selector)]
                // All non-disabled elements...
                .filter(el => ! el.hasAttribute('disabled'))
        },
        firstFocusable() { return this.focusables()[0] },
        lastFocusable() { return this.focusables().slice(-1)[0] },
        nextFocusable() { return this.focusables()[this.nextFocusableIndex()] || this.firstFocusable() },
        prevFocusable() { return this.focusables()[this.prevFocusableIndex()] || this.lastFocusable() },
        nextFocusableIndex() { return (this.focusables().indexOf(document.activeElement) + 1) % (this.focusables().length + 1) },
        prevFocusableIndex() { return Math.max(0, this.focusables().indexOf(document.activeElement)) -1 },
    }"
    x-init="$watch('show', value => {
        if (value) {
            document.body.classList.add('overflow-y-hidden');
            {{ $attributes->has('focusable') ? 'setTimeout(() => firstFocusable().focus(), 100)' : '' }}
        } else {
            document.body.classList.remove('overflow-y-hidden');
        }
    })"
    x-on:open-modal.window="($event.detail === '{{ $name }}' || $event.detail?.name === '{{ $name }}') ? show = true : null"
    x-on:close-modal.window="($event.detail === '{{ $name }}' || $event.detail?.name === '{{ $name }}') ? show = false : null"
    x-on:close.stop="show = false"
    x-on:keydown.escape.window="show = false"
    x-on:keydown.tab.prevent="$event.shiftKey || nextFocusable().focus()"
    x-on:keydown.shift.tab.prevent="prevFocusable().focus()"
    x-show="show"
    style="display: {{ $show ? 'block' : 'none' }};"
>
    <div
        x-show="show"
        class="fixed inset-0 transform transition-all"
        x-on:click="show = false"
        onclick="window.closeModal ? window.closeModal('{{ $name }}') : null"
        x-transition:enter="ease-out duration-300"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="ease-in duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
    >
        <div class="absolute inset-0 bg-void/80 backdrop-blur-sm"></div>
    </div>

    <div
        x-show="show"
        class="mb-6 surface-card overflow-hidden shadow-card transform transition-all sm:w-full {{ $maxWidth }} sm:mx-auto relative z-10"
        x-transition:enter="ease-out duration-300"
        x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
        x-transition:leave="ease-in duration-200"
        x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
        x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
    >
        {{ $slot }}
    </div>
</div>

@once
<script>
    (function () {
        if (window.__myTubeModalInitialized) return;
        window.__myTubeModalInitialized = true;

        window.openModal = function (name) {
            const el = document.getElementById('modal-' + name) || document.querySelector('[data-modal-name="' + name + '"]');
            if (el) {
                el.style.display = 'block';
                document.body.classList.add('overflow-y-hidden');
                if (window.Alpine && el._x_dataStack) {
                    try { el._x_dataStack[0].show = true; } catch (e) {}
                }
            }
            try {
                window.dispatchEvent(new CustomEvent('open-modal', { detail: name }));
            } catch (e) {}
        };

        window.closeModal = function (name) {
            if (name) {
                const el = document.getElementById('modal-' + name) || document.querySelector('[data-modal-name="' + name + '"]');
                if (el) {
                    el.style.display = 'none';
                    document.body.classList.remove('overflow-y-hidden');
                    if (window.Alpine && el._x_dataStack) {
                        try { el._x_dataStack[0].show = false; } catch (e) {}
                    }
                }
                try {
                    window.dispatchEvent(new CustomEvent('close-modal', { detail: name }));
                } catch (e) {}
            } else {
                document.querySelectorAll('[data-modal-name]').forEach(function (el) {
                    el.style.display = 'none';
                    if (window.Alpine && el._x_dataStack) {
                        try { el._x_dataStack[0].show = false; } catch (e) {}
                    }
                });
                document.body.classList.remove('overflow-y-hidden');
            }
        };

        window.addEventListener('open-modal', function (e) {
            const name = typeof e.detail === 'string' ? e.detail : (e.detail && e.detail.name);
            if (!name) return;
            const el = document.getElementById('modal-' + name) || document.querySelector('[data-modal-name="' + name + '"]');
            if (el) {
                el.style.display = 'block';
                document.body.classList.add('overflow-y-hidden');
                if (window.Alpine && el._x_dataStack) {
                    try { el._x_dataStack[0].show = true; } catch (err) {}
                }
            }
        });

        window.addEventListener('close-modal', function (e) {
            const name = typeof e.detail === 'string' ? e.detail : (e.detail && e.detail.name);
            if (!name) return;
            const el = document.getElementById('modal-' + name) || document.querySelector('[data-modal-name="' + name + '"]');
            if (el) {
                el.style.display = 'none';
                document.body.classList.remove('overflow-y-hidden');
                if (window.Alpine && el._x_dataStack) {
                    try { el._x_dataStack[0].show = false; } catch (err) {}
                }
            }
        });

        window.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                window.closeModal();
            }
        });
    })();
</script>
@endonce
