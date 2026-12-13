<x-app-layout>
    @php
        $returnUrl = request()->query('return_url');
        $returnUrl = is_string($returnUrl) && str_starts_with($returnUrl, '/') && ! str_starts_with($returnUrl, '//')
            ? $returnUrl
            : route('admin.users.index');
    @endphp

    <x-slot name="header">
        <div class="detail-page-header">
            <div class="detail-page-title">
                <h1>Modifier un utilisateur</h1>
            </div>
            <a href="{{ $returnUrl }}" class="btn btn-outline-secondary detail-back-button">
                <i class="fas fa-arrow-left mr-1"></i> Retour
            </a>
        </div>
    </x-slot>

    <div class="section-body">
        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif

        <div class="row">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header">
                        <h4>{{ $user->firstname }} {{ $user->name }}</h4>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('admin.users.update', $user) }}">
                            @csrf
                            @method('PUT')

                            <div class="row">
                                <div class="form-group col-md-6">
                                    <x-input-label for="role" :value="__('Role')" />
                                    <select id="role" name="role" class="form-control" required>
                                        @foreach ($roles as $value => $label)
                                            <option value="{{ $value }}" @selected(old('role', $user->role) === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    <x-input-error :messages="$errors->get('role')" class="mt-2" />
                                </div>

                                <div class="form-group col-md-6">
                                    <x-input-label for="name" :value="__('Nom')" />
                                    <x-text-input id="name" class="form-control" type="text" name="name" :value="old('name', $user->name)" required />
                                    <x-input-error :messages="$errors->get('name')" class="mt-2" />
                                </div>

                                <div class="form-group col-md-6">
                                    <x-input-label for="firstname" :value="__('Prenom')" />
                                    <x-text-input id="firstname" class="form-control" type="text" name="firstname" :value="old('firstname', $user->firstname)" required />
                                    <x-input-error :messages="$errors->get('firstname')" class="mt-2" />
                                </div>

                                <div class="form-group col-md-6">
                                    <x-input-label for="email" :value="__('Email')" />
                                    <x-text-input id="email" class="form-control" type="email" name="email" :value="old('email', $user->email)" required />
                                    <x-input-error :messages="$errors->get('email')" class="mt-2" />
                                </div>

                                <div class="form-group col-md-6">
                                    <x-input-label for="num_telephone" :value="__('Numero de telephone')" />
                                    <x-text-input id="num_telephone" class="form-control" type="tel" name="num_telephone" :value="old('num_telephone', $user->num_telephone)" />
                                    <x-input-error :messages="$errors->get('num_telephone')" class="mt-2" />
                                </div>
                            </div>

                            <div class="border-top pt-4 mt-2">
                                @include('admin.users.partials.role-fields', ['user' => $user])
                            </div>

                            <div class="text-right mt-4">
                                <button type="submit" class="btn btn-primary">Enregistrer</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header">
                        <h4>Mot de passe</h4>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('admin.users.password.update', $user) }}">
                            @csrf
                            @method('PUT')

                            <div class="form-group">
                                <x-input-label for="password" :value="__('Nouveau mot de passe')" />
                                <x-text-input id="password" class="form-control" type="password" name="password" required autocomplete="new-password" />
                                <x-input-error :messages="$errors->get('password')" class="mt-2" />
                            </div>

                            <div class="form-group">
                                <x-input-label for="password_confirmation" :value="__('Confirmer le mot de passe')" />
                                <x-text-input id="password_confirmation" class="form-control" type="password" name="password_confirmation" required autocomplete="new-password" />
                            </div>

                            <button type="submit" class="btn btn-warning btn-block">Reinitialiser</button>
                        </form>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h4>Compte</h4>
                    </div>
                    <div class="card-body">
                        <p class="mb-3">
                            Statut actuel :
                            <span class="badge {{ $user->statut_compte ? 'badge-success' : 'badge-secondary' }}">
                                {{ $user->statut_compte ? 'Actif' : 'Inactif' }}
                            </span>
                        </p>

                        @unless (auth()->user()->is($user))
                            <form method="POST" action="{{ route('admin.users.status.update', $user) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="return_url" value="{{ $returnUrl }}">
                                <button type="submit" class="btn btn-outline-warning btn-block">
                                    {{ $user->statut_compte ? 'Desactiver le compte' : 'Activer le compte' }}
                                </button>
                            </form>
                        @else
                            <div class="alert alert-info mb-0">Vous ne pouvez pas desactiver votre propre compte.</div>
                        @endunless
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
