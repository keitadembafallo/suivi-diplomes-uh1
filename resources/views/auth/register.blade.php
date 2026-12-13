<x-guest-layout>
    <form method="POST" action="{{ route('register') }}">
        @csrf

        <!-- Name -->
        <div class="form-group">
            <x-input-label for="name" :value="__('Nom')" />
            <x-text-input id="name" type="text" name="name" :value="old('name')" required autofocus autocomplete="family-name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <!-- Firstname -->
        <div class="form-group">
            <x-input-label for="firstname" :value="__('Prenom')" />
            <x-text-input id="firstname" type="text" name="firstname" :value="old('firstname')" required autocomplete="given-name" />
            <x-input-error :messages="$errors->get('firstname')" class="mt-2" />
        </div>

        <!-- Phone Number -->
        <div class="form-group">
            <x-input-label for="num_telephone" :value="__('Numéro de téléphone')" />
            <x-text-input id="num_telephone" type="tel" name="num_telephone" :value="old('num_telephone')" autocomplete="tel" />
            <x-input-error :messages="$errors->get('num_telephone')" class="mt-2" />
        </div>

        <!-- Email Address -->
        <div class="form-group">
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="form-group">
            <x-input-label for="password" :value="__('Mot de passe')" />

            <x-text-input id="password" type="password" name="password" required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Confirm Password -->
        <div class="form-group">
            <x-input-label for="password_confirmation" :value="__('Confirmer le mot de passe')" />

            <x-text-input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="d-flex align-items-center justify-content-end">
            <a class="small mr-3" href="{{ route('login') }}">
                {{ __('Deja inscrit ?') }}
            </a>

            <x-primary-button>
                {{ __('Créer le compte') }}
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
