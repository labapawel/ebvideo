<x-app-layout>
    <x-slot name="header">
        <p class="eyebrow mb-1">Konto</p>
        <h1 class="text-heading font-medium text-quartz leading-tight">
            {{ __('Profil użytkownika') }}
        </h1>
    </x-slot>

    <div class="space-y-8 max-w-4xl">
        <div class="surface-card p-6 sm:p-8">
            <div class="max-w-xl">
                @include('profile.partials.update-profile-information-form')
            </div>
        </div>

        <div class="surface-card p-6 sm:p-8">
            <div class="max-w-xl">
                @include('profile.partials.update-password-form')
            </div>
        </div>

        <div class="surface-card p-6 sm:p-8">
            <div class="max-w-xl">
                @include('profile.partials.delete-user-form')
            </div>
        </div>
    </div>
</x-app-layout>
