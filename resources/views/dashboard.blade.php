<x-app-layout>
    <x-slot name="header">
        <h2 class="font-display text-heading-sm font-medium text-quartz">
            {{ __('Dashboard') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="surface-card overflow-hidden shadow-card">
                <div class="p-6 text-mist">
                    {{ __("You're logged in!") }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
