<x-app-layout>
    @php
        $returnUrl = request()->query('return_url');
        $returnUrl = is_string($returnUrl) && str_starts_with($returnUrl, '/') && ! str_starts_with($returnUrl, '//')
            ? $returnUrl
            : route('admin.users.index');
    @endphp

    <x-slot name="header">
        <h1>Creer un compte utilisateur</h1>
    </x-slot>

    <div class="section-body">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h4>Nouveau compte</h4>
                        <div class="card-header-action">
                            <a href="{{ $returnUrl }}" class="btn btn-light">Liste des utilisateurs</a>
                        </div>
                    </div>
                    <div class="card-body">
                        @if (session('status'))
                            <div class="alert alert-success">{{ session('status') }}</div>
                        @endif

                        <form method="POST" action="{{ route('admin.users.store') }}">
                            @csrf

                            <div class="row">
                                <div class="form-group col-md-6">
                                    <x-input-label for="role" :value="__('Role')" />
                                    <select id="role" name="role" required class="form-control">
                                        @foreach ($roles as $value => $label)
                                            <option value="{{ $value }}" @selected(old('role', 'etudiant') === $value)>
                                                {{ $label }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <x-input-error :messages="$errors->get('role')" class="mt-2" />
                                </div>

                                <div class="form-group col-md-6">
                                    <x-input-label for="name" :value="__('Nom')" />
                                    <x-text-input id="name" class="form-control" type="text" name="name" :value="old('name')" required autofocus autocomplete="family-name" />
                                    <x-input-error :messages="$errors->get('name')" class="mt-2" />
                                </div>

                                <div class="form-group col-md-6">
                                    <x-input-label for="firstname" :value="__('Prenom')" />
                                    <x-text-input id="firstname" class="form-control" type="text" name="firstname" :value="old('firstname')" required autocomplete="given-name" />
                                    <x-input-error :messages="$errors->get('firstname')" class="mt-2" />
                                </div>

                                <div class="form-group col-md-6">
                                    <x-input-label for="email" :value="__('Email')" />
                                    <x-text-input id="email" class="form-control" type="email" name="email" :value="old('email')" required autocomplete="email" />
                                    <x-input-error :messages="$errors->get('email')" class="mt-2" />
                                </div>

                                <div class="form-group col-md-6">
                                    <x-input-label for="num_telephone" :value="__('Numero de telephone')" />
                                    <x-text-input id="num_telephone" class="form-control" type="tel" name="num_telephone" :value="old('num_telephone')" autocomplete="tel" />
                                    <x-input-error :messages="$errors->get('num_telephone')" class="mt-2" />
                                </div>

                                <div class="form-group col-md-6">
                                    <x-input-label for="password" :value="__('Mot de passe')" />
                                    <x-text-input id="password" class="form-control" type="password" name="password" required autocomplete="new-password" />
                                    <x-input-error :messages="$errors->get('password')" class="mt-2" />
                                </div>

                                <div class="form-group col-md-6">
                                    <x-input-label for="password_confirmation" :value="__('Confirmer le mot de passe')" />
                                    <x-text-input id="password_confirmation" class="form-control" type="password" name="password_confirmation" required autocomplete="new-password" />
                                    <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
                                </div>
                            </div>

                            <div class="border-top pt-4 mt-2">
                                @include('admin.users.partials.role-fields', ['user' => null])
                            </div>

                            <div class="text-right mt-4">
                                <a href="{{ $returnUrl }}" class="btn btn-light">Annuler</a>
                                <button type="submit" class="btn btn-primary">Creer le compte</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
