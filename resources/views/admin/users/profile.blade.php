<x-app-layout>
    <x-slot name="header">
        <div class="detail-page-header">
            <div class="detail-page-title">
                <h1>{{ __('Completer les informations du compte') }}</h1>
                <p class="detail-page-subtitle">
                    {{ $user->firstname }} {{ $user->name }} - {{ $user->role }}
                </p>
            </div>
            <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary detail-back-button">
                <i class="fas fa-arrow-left mr-1"></i> Retour
            </a>
        </div>
    </x-slot>

    <div class="section-body">
        <div class="row">
            <div class="col-lg-10 col-xl-8">
                <div class="card">
                    <div class="card-body">
                    @if (session('status'))
                        <div class="alert alert-success">
                            {{ session('status') }}
                        </div>
                    @endif

                    @if ($user->role === 'etudiant')
                        <form method="POST" action="{{ route('admin.users.profile.update', $user) }}">
                            @csrf
                            @method('PUT')

                            <div class="row">
                                <div class="form-group col-md-6">
                                    <x-input-label for="CNE" :value="__('CNE')" />
                                    <x-text-input id="CNE" type="text" name="CNE" :value="old('CNE', $user->etudiant?->CNE)" required />
                                    <x-input-error :messages="$errors->get('CNE')" class="mt-2" />
                                </div>

                                <div class="form-group col-md-6">
                                    <x-input-label for="CIN" :value="__('CIN')" />
                                    <x-text-input id="CIN" type="text" name="CIN" :value="old('CIN', $user->etudiant?->CIN)" required />
                                    <x-input-error :messages="$errors->get('CIN')" class="mt-2" />
                                </div>

                                <div class="form-group col-md-6">
                                    <x-input-label for="sexe" :value="__('Sexe')" />
                                    <select id="sexe" name="sexe" required class="form-control">
                                        @foreach (['Masculin', 'Feminin'] as $sexe)
                                            <option value="{{ $sexe }}" @selected(old('sexe', $user->etudiant?->sexe) === $sexe)>
                                                {{ $sexe }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <x-input-error :messages="$errors->get('sexe')" class="mt-2" />
                                </div>

                                <div class="form-group col-md-6">
                                    <x-input-label for="situation_familiale" :value="__('Situation familiale')" />
                                    <x-text-input id="situation_familiale" type="text" name="situation_familiale" :value="old('situation_familiale', $user->etudiant?->situation_familiale)" />
                                    <x-input-error :messages="$errors->get('situation_familiale')" class="mt-2" />
                                </div>

                                <div class="form-group col-md-6">
                                    <x-input-label for="code_apogee" :value="__('Code Apogee')" />
                                    <x-text-input id="code_apogee" type="text" name="code_apogee" :value="old('code_apogee', $user->etudiant?->code_apogee)" required />
                                    <x-input-error :messages="$errors->get('code_apogee')" class="mt-2" />
                                </div>

                                <div class="form-group col-md-6">
                                    <x-input-label for="date_naissance" :value="__('Date de naissance')" />
                                    <x-text-input id="date_naissance" type="date" name="date_naissance" :value="old('date_naissance', $user->etudiant?->date_naissance)" required />
                                    <x-input-error :messages="$errors->get('date_naissance')" class="mt-2" />
                                </div>

                                <div class="form-group col-md-6">
                                    <x-input-label for="pays_naissance" :value="__('Pays de naissance')" />
                                    <x-text-input id="pays_naissance" type="text" name="pays_naissance" :value="old('pays_naissance', $user->etudiant?->pays_naissance)" required />
                                    <x-input-error :messages="$errors->get('pays_naissance')" class="mt-2" />
                                </div>

                                <div class="form-group col-md-6">
                                    <x-input-label for="nationalite" :value="__('Nationalite')" />
                                    <x-text-input id="nationalite" type="text" name="nationalite" :value="old('nationalite', $user->etudiant?->nationalite)" required />
                                    <x-input-error :messages="$errors->get('nationalite')" class="mt-2" />
                                </div>

                                <div class="form-group col-md-6">
                                    <x-input-label for="filiere" :value="__('Filiere')" />
                                    <x-text-input id="filiere" type="text" name="filiere" :value="old('filiere', $user->etudiant?->filiere)" required />
                                    <x-input-error :messages="$errors->get('filiere')" class="mt-2" />
                                </div>

                                <div class="form-group col-md-6">
                                    <x-input-label for="date_inscription" :value="__('Date inscription')" />
                                    <x-text-input id="date_inscription" type="date" name="date_inscription" :value="old('date_inscription', $user->etudiant?->date_inscription)" required />
                                    <x-input-error :messages="$errors->get('date_inscription')" class="mt-2" />
                                </div>

                                <div class="form-group col-md-6">
                                    <x-input-label for="niveau_etude_actuel" :value="__('Niveau actuel')" />
                                    <x-text-input id="niveau_etude_actuel" type="text" name="niveau_etude_actuel" :value="old('niveau_etude_actuel', $user->etudiant?->niveau_etude_actuel)" required />
                                    <x-input-error :messages="$errors->get('niveau_etude_actuel')" class="mt-2" />
                                </div>

                                <div class="form-group col-md-6">
                                    <x-input-label for="photo" :value="__('Photo')" />
                                    <x-text-input id="photo" type="text" name="photo" :value="old('photo', $user->etudiant?->photo)" />
                                    <x-input-error :messages="$errors->get('photo')" class="mt-2" />
                                </div>

                                <div class="form-group col-12">
                                    <x-input-label for="adresse" :value="__('Adresse')" />
                                    <textarea id="adresse" name="adresse" required rows="4" class="form-control">{{ old('adresse', $user->etudiant?->adresse) }}</textarea>
                                    <x-input-error :messages="$errors->get('adresse')" class="mt-2" />
                                </div>
                            </div>

                            <div class="d-flex align-items-center justify-content-end">
                                <a href="{{ route('admin.users.create') }}" class="small mr-3">
                                    {{ __('Creer un autre compte') }}
                                </a>

                                <x-primary-button>
                                    {{ __('Enregistrer la fiche etudiant') }}
                                </x-primary-button>
                            </div>
                        </form>
                    @elseif (in_array($user->role, ['doyen', 'agent_scolarite'], true))
                        <form method="POST" action="{{ route('admin.users.profile.update', $user) }}">
                            @csrf
                            @method('PUT')

                            <div class="form-group">
                                <x-input-label for="etablissement_id" :value="__('Etablissement')" />
                                <select id="etablissement_id" name="etablissement_id" required class="form-control">
                                    <option value="">{{ __('Choisir un etablissement') }}</option>
                                    @foreach ($etablissements as $etablissement)
                                        <option value="{{ $etablissement->id }}" @selected((int) old('etablissement_id', $assignedEtablissement?->id) === $etablissement->id)>
                                            {{ $etablissement->nom }} ({{ $etablissement->abreviation }})
                                        </option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('etablissement_id')" class="mt-2" />
                            </div>

                            <div class="d-flex align-items-center justify-content-end">
                                <a href="{{ route('admin.users.create') }}" class="small mr-3">
                                    {{ __('Creer un autre compte') }}
                                </a>

                                <x-primary-button>
                                    {{ __('Enregistrer l’affectation') }}
                                </x-primary-button>
                            </div>
                        </form>
                    @elseif (in_array($user->role, ['president', 'agent_presidence'], true))
                        <form method="POST" action="{{ route('admin.users.profile.update', $user) }}">
                            @csrf
                            @method('PUT')

                            <div class="form-group">
                                <x-input-label for="universite_id" :value="__('Universite')" />
                                <select id="universite_id" name="universite_id" required class="form-control">
                                    <option value="">{{ __('Choisir une universite') }}</option>
                                    @foreach ($universites as $universite)
                                        <option value="{{ $universite->id }}" @selected((int) old('universite_id', $assignedUniversite?->id) === $universite->id)>
                                            {{ $universite->nom }} ({{ $universite->abreviation }})
                                        </option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('universite_id')" class="mt-2" />
                            </div>

                            <div class="d-flex align-items-center justify-content-end">
                                <a href="{{ route('admin.users.create') }}" class="small mr-3">
                                    {{ __('Creer un autre compte') }}
                                </a>

                                <x-primary-button>
                                    {{ __('Enregistrer l’affectation') }}
                                </x-primary-button>
                            </div>
                        </form>
                    @else
                        <div class="alert alert-light border">
                            <p class="mb-0">
                                {{ __('Ce role ne demande pas d’informations complementaires dans les tables actuelles.') }}
                            </p>

                            <div class="mt-4">
                                <a href="{{ route('admin.users.create') }}" class="small">
                                    {{ __('Creer un autre compte') }}
                                </a>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
