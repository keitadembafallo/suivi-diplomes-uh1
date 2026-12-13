<x-guest-layout>
    <div class="mb-4 text-muted">
        {{ __('Mot de passe oublie ? Indiquez votre adresse email et nous vous enverrons un lien pour en choisir un nouveau.') }}
    </div>

    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}">
        @csrf

        <!-- Email Address -->
        <div class="form-group">
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autofocus />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="d-flex align-items-center justify-content-end">
            <x-primary-button>
                {{ __('Envoyer le lien de reinitialisation') }}
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
