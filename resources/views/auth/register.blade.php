<x-guest-layout>
    <form method="POST" action="{{ route('register') }}">
        @csrf

        <!-- Name -->
        <div>
            <x-input-label for="name" :value="__('Name')" />
            <x-text-input id="name" class="block mt-1 w-full" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <!-- Email Address -->
        <div class="mt-4">
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mt-4">
            <x-input-label for="password" :value="__('Password')" />

            <x-text-input id="password" class="block mt-1 w-full"
                            type="password"
                            name="password"
                            required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Confirm Password -->
        <div class="mt-4">
            <x-input-label for="password_confirmation" :value="__('Confirm Password')" />

            <x-text-input id="password_confirmation" class="block mt-1 w-full"
                            type="password"
                            name="password_confirmation" required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <!-- Terms and Conditions -->
        <div class="mt-4">
            <div class="flex items-start">
                <input id="terms" type="checkbox" name="terms" value="1" {{ old('terms') ? 'checked' : '' }} required class="mt-0.5 rounded-sm border-obsidian-edge bg-void text-frosted-lilac focus:ring-frosted-lilac focus:ring-offset-void">
                <div class="ms-2 text-body-sm text-ash">
                    <label for="terms" class="cursor-pointer select-none">
                        {{ __('I agree to the') }}
                    </label>
                    <button type="button" x-data="" x-on:click.prevent="$dispatch('open-modal', 'terms-of-service')" onclick="window.openModal ? window.openModal('terms-of-service') : (window.dispatchEvent(new CustomEvent('open-modal', {detail: 'terms-of-service'})))" class="underline text-frosted-lilac hover:text-quartz focus:outline-none">
                        {{ __('Terms of Service') }}
                    </button>
                </div>
            </div>
            <x-input-error :messages="$errors->get('terms')" class="mt-2" />
        </div>

        <div class="flex items-center justify-end mt-6">
            <a class="text-body-sm text-ash underline underline-offset-2 transition hover:text-quartz rounded-nav focus:outline-none focus:ring-2 focus:ring-frosted-lilac" href="{{ route('login') }}">
                {{ __('Already registered?') }}
            </a>

            <x-primary-button class="ms-4">
                {{ __('Register') }}
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
